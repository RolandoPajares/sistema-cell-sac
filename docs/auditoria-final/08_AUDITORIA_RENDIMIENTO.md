# Auditoría de rendimiento

Estado: NO VALIDADO.

No se ejecutaron cargas de 10/25/50/100 usuarios, percentiles, CPU, memoria, planes SQL ni volumen comercial.

npm run build terminó fuera del sandbox con Vite 8.3.3, pero avisó que tres imágenes /assets/cell-legacy no se resolvieron. El CSS principal supera 1 MB sin gzip; medir antes de optimizar.

Objetivos QA propuestos: catálogo p95 menor a 500 ms, checkout p95 menor a 1 s sin externos, error menor a 1% y cero N+1.
