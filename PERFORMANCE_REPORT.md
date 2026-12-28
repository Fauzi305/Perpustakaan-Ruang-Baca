# Performance report

No frontend quality reduction was applied. All 123 CSS/JS/image distributions are byte-identical. Existing reader texture limits, disposal, asynchronous deduplication, 2D fallback and demand-rendering logic remain intact. The frontend harness traversed 200 pages with simulated 390/1440 widths and confirmed bounded textures (4/8), disposal and idle scheduling. It uses substitutes for PDF/DOM/GPU behavior and does not measure real GPU memory or FPS.

The final warm HTTP comparison requested the same guest book-detail page with identical disposable data, sequentially, 15 samples per version. Native PHP median: **23.72 ms**, sampled p95: **31.81 ms**. CI4 development median: **124.23 ms**, sampled p95: **201.51 ms**. Raw samples are in docs/evidence/baseline-comparison.json.

This local test shows additional framework/bootstrap overhead. It does **not** demonstrate a speed improvement, production capacity, or a causal decomposition. It uses PHP development servers, no controlled production tuning and a small sample on a shared workstation; the measured p95 is the largest of 15 observations. Apache acceptance verified functionality separately, not a comparable performance benchmark.

A confirmed redundant backend operation was reduced: database timezone setup runs once per request instead of once per repository construction. The retained community reply query already batches threads rather than issuing one reply query per topic. No index/schema redesign was necessary for this migration; existing lookup indexes and active-copy uniqueness are retained.

Not measured: production request throughput, concurrent MySQL contention, request/texture memory growth in long native sessions, device GPU power, end-user network load, mobile touch latency, FPS. Test OPcache/config caching and representative data volume in the actual deployment before setting a performance target. No fabricated metrics or blanket lag-free claim is made.
