from __future__ import annotations

import os
import time

import boto3
from botocore.client import Config
from botocore.exceptions import BotoCoreError, ClientError


def main() -> None:
    endpoint = os.environ.get("S3_ENDPOINT", "http://minio:9000")
    access_key = os.environ.get("S3_ACCESS_KEY", "minioadmin")
    secret_key = os.environ.get("S3_SECRET_KEY", "minioadmin")
    bucket = os.environ.get("S3_BUCKET", "visioguard")

    client = boto3.client(
        "s3",
        endpoint_url=endpoint,
        aws_access_key_id=access_key,
        aws_secret_access_key=secret_key,
        region_name="us-east-1",
        config=Config(s3={"addressing_style": "path"}),
    )

    for attempt in range(30):
        try:
            client.head_bucket(Bucket=bucket)
            print(f"Bucket '{bucket}' is ready.")
            return
        except ClientError as error:
            code = error.response.get("Error", {}).get("Code", "")
            if code not in {"404", "NoSuchBucket", "NotFound"}:
                raise

            try:
                client.create_bucket(Bucket=bucket)
                print(f"Created bucket '{bucket}'.")
                return
            except ClientError as create_error:
                code = create_error.response.get("Error", {}).get("Code", "")
                if code == "BucketAlreadyOwnedByYou":
                    return
                raise
        except BotoCoreError:
            if attempt == 29:
                raise
            time.sleep(2)


if __name__ == "__main__":
    main()
