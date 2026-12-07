import http from 'node:http';
import os from 'node:os';
import fs from 'node:fs/promises';
import crypto from 'node:crypto';
import { pathToFileURL } from 'node:url';

const REQUIRED_OPERATIONS = ['stock', 'ventas', 'pagos', 'transferencias', 'configuraciones'];

function hostUsage() {
    const totals = os.cpus().reduce((result, { times }) => {
        result.idle += times.idle;
        result.total += Object.values(times).reduce((sum, time) => sum + time, 0);
        return result;
    }, { idle: 0, total: 0 });
    return { ...totals, usedBytes: os.totalmem() - os.freemem() };
}

function interpolate(value, context) {
    if (typeof value === 'string') {
        return value.replace(/\{\{(request_id|worker|iteration|timestamp)\}\}/g, (_, key) => String(context[key]));
    }
    if (Array.isArray(value)) {
        return value.map((item) => interpolate(item, context));
    }
    if (value && typeof value === 'object') {
        return Object.fromEntries(Object.entries(value).map(([key, item]) => [key, interpolate(item, context)]));
    }
    return value;
}

function request(url, agent, scenario, context) {
    return new Promise((resolve) => {
        const start = performance.now();
        let settled = false;
        const finish = (status) => {
            if (!settled) {
                settled = true;
                resolve({ status, ms: performance.now() - start });
            }
        };
        const body = scenario.body === undefined ? undefined : JSON.stringify(interpolate(scenario.body, context));
        const headers = { ...interpolate(scenario.headers ?? {}, context), 'x-qa-concurrency-request': context.request_id };
        if (body !== undefined && !Object.keys(headers).some((key) => key.toLowerCase() === 'content-type')) {
            headers['content-type'] = 'application/json';
        }
        const request = http.request(url, {
            agent,
            method: scenario.method,
            headers,
        }, (response) => {
            response.once('error', () => finish('transport_error'));
            response.on('end', () => finish(response.statusCode));
            response.resume();
        });
        const timeout = setTimeout(() => request.destroy(), 15_000);
        request.once('close', () => clearTimeout(timeout));
        request.once('error', () => finish('transport_error'));
        if (body !== undefined) {
            request.write(body);
        }
        request.end();
    });
}

function validateScenario(scenario, index) {
    if (!scenario || typeof scenario !== 'object' || typeof scenario.name !== 'string' ||
        typeof scenario.method !== 'string' || typeof scenario.path !== 'string' ||
        scenario.replay_safe !== true) {
        throw new Error(`Scenario ${index + 1} must declare name, method, path, and replay_safe=true.`);
    }
    scenario.method = scenario.method.toUpperCase();
    if (!['GET', 'POST', 'PUT', 'PATCH', 'DELETE'].includes(scenario.method)) {
        throw new Error(`Scenario ${scenario.name} has an unsupported HTTP method.`);
    }
    if (!scenario.path.startsWith('/') || scenario.path.includes('#')) {
        throw new Error(`Scenario ${scenario.name} must use a local absolute path without a fragment.`);
    }
    if (scenario.expected_status !== undefined &&
        (!Array.isArray(scenario.expected_status) || scenario.expected_status.some((status) => !Number.isInteger(status)))) {
        throw new Error(`Scenario ${scenario.name} has invalid expected_status.`);
    }
    return scenario;
}

async function loadScenarios(scenarioFile) {
    if (!scenarioFile) {
        return [{ name: 'http', method: 'GET', path: null, replay_safe: true }];
    }
    const parsed = JSON.parse(await fs.readFile(scenarioFile, 'utf8'));
    if (!parsed || parsed.qa !== true || !Array.isArray(parsed.operations)) {
        throw new Error('Scenario file must declare qa=true and an operations array.');
    }
    const scenarios = parsed.operations.map(validateScenario);
    const names = new Set(scenarios.map(({ name }) => name));
    const missing = REQUIRED_OPERATIONS.filter((name) => !names.has(name));
    if (missing.length || scenarios.length !== REQUIRED_OPERATIONS.length) {
        throw new Error(`Scenario file must contain exactly these operations: ${REQUIRED_OPERATIONS.join(', ')}.`);
    }
    return scenarios;
}

export async function measureHttp(base, requestPath, samples, stages, scenarioFile = null) {
    const origin = new URL(base);
    const port = Number(origin.port);
    if (origin.protocol !== 'http:' || origin.hostname !== '127.0.0.1' ||
        port < 1024 || [3306, 15327].includes(port) || origin.username || origin.password ||
        origin.pathname !== '/' || origin.search || origin.hash) {
        throw new Error('Expected the loopback Origin of a synthetic HTTP instance on a dedicated port.');
    }
    const defaultUrl = new URL(requestPath, origin);
    if (!requestPath.startsWith('/') || defaultUrl.origin !== origin.origin || defaultUrl.hash) {
        throw new Error('Expected a request path on the synthetic HTTP instance.');
    }
    if (!Number.isInteger(samples) || samples < 1 || samples > 1000 || stages.length === 0 ||
        stages.some((workers, index) => !Number.isInteger(workers) || workers < 1 || workers > 32 ||
            workers > samples || (index > 0 && workers <= stages[index - 1]))) {
        throw new Error('Expected 1-1000 samples per stage and increasing concurrency between 1 and 32.');
    }

    const scenarios = await loadScenarios(scenarioFile);
    const reports = [];
    const scenarioMode = Boolean(scenarioFile);
    for (const scenario of scenarios) {
        const scenarioReports = [];
        const url = new URL(scenario.path ?? requestPath, origin);
        if (url.origin !== origin.origin || url.hash) {
            throw new Error(`Scenario ${scenario.name} points outside the synthetic HTTP origin.`);
        }
        for (const workers of stages) {
            const agent = new http.Agent({ keepAlive: true, maxSockets: workers });
            const results = [];
            let next = 0;
            const before = hostUsage();
            let peakRam = before.usedBytes;
            const sampler = setInterval(() => { peakRam = Math.max(peakRam, hostUsage().usedBytes); }, 250);
            const start = performance.now();
            try {
                await Promise.all(Array.from({ length: workers }, async (_, worker) => {
                    while (next < samples) {
                        const iteration = next++;
                        results.push(await request(url, agent, scenario, {
                            request_id: crypto.randomUUID(), worker, iteration, timestamp: Date.now(),
                        }));
                    }
                }));
            } finally {
                clearInterval(sampler);
                agent.destroy();
            }
            const seconds = (performance.now() - start) / 1000;
            const after = hostUsage();
            const statuses = {};
            const successful = [];
            for (const { status, ms } of results) {
                statuses[status] = (statuses[status] ?? 0) + 1;
                if (scenario.expected_status?.includes(status) ?? (status >= 200 && status < 300)) {
                    successful.push(ms);
                }
            }
            successful.sort((left, right) => left - right);
            const percentile = (fraction) => successful.length ? successful[Math.ceil(successful.length * fraction) - 1] : null;
            const cpuTime = after.total - before.total;
            scenarioReports.push({
                workers,
                requests: results.length,
                successful: successful.length,
                errors: results.length - successful.length,
                error_rate: (results.length - successful.length) / results.length,
                statuses,
                seconds,
                rps: results.length / seconds,
                successful_rps: successful.length / seconds,
                p50_ms: percentile(.5),
                p95_ms: percentile(.95),
                p99_ms: percentile(.99),
                host_cpu_percent: cpuTime > 0 ? 100 * (1 - (after.idle - before.idle) / cpuTime) : null,
                host_peak_sampled_ram_used_bytes: Math.max(peakRam, after.usedBytes),
            });
        }
        reports.push(scenarioMode ? { operation: scenario.name, stages: scenarioReports } : scenarioReports);
    }
    return scenarioMode ? reports : reports[0];
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
    try {
        const [, , base, requestPath, samples, stages, scenarioFile] = process.argv;
        const result = await measureHttp(base, requestPath, Number(samples), stages.split(',').map(Number), scenarioFile);
        console.log(JSON.stringify(result, null, 2));
        const stageReports = scenarioFile ? result.flatMap(({ stages: reports }) => reports) : result;
        process.exitCode = stageReports.some((stage) => stage.errors > 0) ? 1 : 0;
    } catch (error) {
        console.error(error.message);
        process.exitCode = 1;
    }
}
