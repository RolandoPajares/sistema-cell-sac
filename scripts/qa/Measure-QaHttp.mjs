import http from 'node:http';
import os from 'node:os';
import { pathToFileURL } from 'node:url';

function hostUsage() {
    const totals = os.cpus().reduce((result, { times }) => {
        result.idle += times.idle;
        result.total += Object.values(times).reduce((sum, time) => sum + time, 0);
        return result;
    }, { idle: 0, total: 0 });
    return { ...totals, usedBytes: os.totalmem() - os.freemem() };
}

function request(url, agent) {
    return new Promise((resolve) => {
        const start = performance.now();
        const finish = (status) => resolve({ status, ms: performance.now() - start });
        const request = http.get(url, { agent }, (response) => {
            response.once('error', () => finish('transport_error'));
            response.on('end', () => finish(response.statusCode));
            response.resume();
        });
        const timeout = setTimeout(() => request.destroy(), 15_000);
        request.once('close', () => clearTimeout(timeout));
        request.once('error', () => finish('transport_error'));
    });
}

export async function measureHttp(base, requestPath, samples, stages) {
    const origin = new URL(base);
    const port = Number(origin.port);
    if (origin.protocol !== 'http:' || origin.hostname !== '127.0.0.1' ||
        port < 1024 || [3306, 15327].includes(port) || origin.username || origin.password ||
        origin.pathname !== '/' || origin.search || origin.hash) {
        throw new Error('Expected the loopback Origin of a synthetic HTTP instance on a dedicated port.');
    }
    const url = new URL(requestPath, origin);
    if (!requestPath.startsWith('/') || url.origin !== origin.origin || url.hash) {
        throw new Error('Expected a request path on the synthetic HTTP instance.');
    }
    if (!Number.isInteger(samples) || samples < 1 || samples > 1000 || stages.length === 0 ||
        stages.some((workers, index) => !Number.isInteger(workers) || workers < 1 || workers > 32 ||
            workers > samples || (index > 0 && workers <= stages[index - 1]))) {
        throw new Error('Expected 1-1000 samples per stage and increasing concurrency between 1 and 32.');
    }

    const reports = [];
    for (const workers of stages) {
        const agent = new http.Agent({ keepAlive: true, maxSockets: workers });
        const results = [];
        let next = 0;
        const before = hostUsage();
        let peakRam = before.usedBytes;
        const sampler = setInterval(() => { peakRam = Math.max(peakRam, hostUsage().usedBytes); }, 250);
        const start = performance.now();
        try {
            await Promise.all(Array.from({ length: workers }, async () => {
                while (next++ < samples) {
                    results.push(await request(url, agent));
                }
            }));
        } finally {
            clearInterval(sampler);
            agent.destroy();
        }
        const seconds = (performance.now() - start) / 1000;
        const after = hostUsage();
        const statuses = {};
        const successes = [];
        for (const { status, ms } of results) {
            statuses[status] = (statuses[status] ?? 0) + 1;
            if (status >= 200 && status < 300) {
                successes.push(ms);
            }
        }
        successes.sort((left, right) => left - right);
        const percentile = (fraction) => successes.length ? successes[Math.ceil(successes.length * fraction) - 1] : null;
        const cpuTime = after.total - before.total;
        reports.push({
            workers,
            requests: results.length,
            successful: successes.length,
            errors: results.length - successes.length,
            error_rate: (results.length - successes.length) / results.length,
            statuses,
            seconds,
            rps: results.length / seconds,
            successful_rps: successes.length / seconds,
            p50_ms: percentile(.5),
            p95_ms: percentile(.95),
            p99_ms: percentile(.99),
            host_cpu_percent: cpuTime > 0 ? 100 * (1 - (after.idle - before.idle) / cpuTime) : null,
            host_peak_sampled_ram_used_bytes: Math.max(peakRam, after.usedBytes),
        });
    }
    return reports;
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
    try {
        const [, , base, requestPath, samples, stages] = process.argv;
        const result = await measureHttp(base, requestPath, Number(samples), stages.split(',').map(Number));
        console.log(JSON.stringify(result, null, 2));
        process.exitCode = result.some((stage) => stage.errors > 0) ? 1 : 0;
    } catch (error) {
        console.error(error.message);
        process.exitCode = 1;
    }
}
