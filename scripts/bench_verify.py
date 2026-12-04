from __future__ import annotations

import argparse
import asyncio
import json
import os
import statistics
import time
from pathlib import Path

import httpx


def percentile(values: list[float], fraction: float) -> float:
    ordered = sorted(values)
    index = min(len(ordered) - 1, max(0, round((len(ordered) - 1) * fraction)))

    return ordered[index]


async def benchmark(
    *,
    url: str,
    image: bytes,
    filename: str,
    employee_id: int,
    token: str,
    reference_embedding: list[float] | None,
    requests: int,
    concurrency: int,
    warmup: int,
) -> list[float]:
    semaphore = asyncio.Semaphore(concurrency)
    timeout = httpx.Timeout(30.0)

    async with httpx.AsyncClient(timeout=timeout) as client:
        async def send_one() -> float:
            async with semaphore:
                started = time.perf_counter()
                response = await client.post(
                    f"{url.rstrip('/')}/api/v1/face/verify",
                    headers={"X-Internal-Token": token},
                    data={
                        "employee_id": str(employee_id),
                        **(
                            {"reference_embedding": json.dumps(reference_embedding)}
                            if reference_embedding is not None
                            else {}
                        ),
                    },
                    files={"image": (filename, image, "image/jpeg")},
                )
                response.raise_for_status()
                response.json()

                return (time.perf_counter() - started) * 1000

        for _ in range(warmup):
            await send_one()

        return await asyncio.gather(*(send_one() for _ in range(requests)))


def main() -> None:
    parser = argparse.ArgumentParser(description="Benchmark endpoint face verify yang aktif.")
    parser.add_argument("--image", required=True, type=Path, help="Selfie valid untuk akun uji")
    parser.add_argument("--employee-id", required=True, type=int)
    parser.add_argument(
        "--reference-embedding",
        type=Path,
        help="JSON array embedding referensi (opsional, untuk benchmark tanpa DB)",
    )
    parser.add_argument("--url", default="http://127.0.0.1:8001")
    parser.add_argument("--requests", type=int, default=100)
    parser.add_argument("--concurrency", type=int, default=5)
    parser.add_argument("--warmup", type=int, default=5)
    args = parser.parse_args()

    token = os.environ.get("VISION_API_KEY", "")
    if not token:
        parser.error("Set VISION_API_KEY di environment; jangan kirim token sebagai argumen CLI.")
    if args.requests < 1 or args.concurrency < 1:
        parser.error("--requests dan --concurrency harus positif.")
    if args.warmup < 0:
        parser.error("--warmup tidak boleh negatif.")

    image = args.image.read_bytes()
    reference_embedding = (
        json.loads(args.reference_embedding.read_text(encoding="utf-8"))
        if args.reference_embedding
        else None
    )
    timings = asyncio.run(
        benchmark(
            url=args.url,
            image=image,
            filename=args.image.name,
            employee_id=args.employee_id,
            token=token,
            reference_embedding=reference_embedding,
            requests=args.requests,
            concurrency=args.concurrency,
            warmup=args.warmup,
        )
    )

    print(
        f"Requests: {len(timings)}; concurrency: {args.concurrency}; warm-up: {args.warmup}"
    )
    print(f"Mean: {statistics.mean(timings):.1f} ms")
    print(f"p50: {percentile(timings, 0.50):.1f} ms")
    print(f"p95: {percentile(timings, 0.95):.1f} ms")
    print(f"p99: {percentile(timings, 0.99):.1f} ms")
    print(f"Max: {max(timings):.1f} ms")


if __name__ == "__main__":
    main()
