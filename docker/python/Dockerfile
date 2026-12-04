ARG PYTHON_VERSION=3.12
FROM python:${PYTHON_VERSION}-slim

ARG INSTALL_AI_DEPS=false

ENV PYTHONDONTWRITEBYTECODE=1 \
    PYTHONUNBUFFERED=1 \
    PIP_NO_CACHE_DIR=1

WORKDIR /app

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libgl1 \
        libglib2.0-0 \
        ffmpeg \
    && rm -rf /var/lib/apt/lists/*

COPY vision-python/requirements.txt /app/requirements.txt
RUN pip install --no-cache-dir -r /app/requirements.txt

COPY vision-python/requirements-ai.txt /app/requirements-ai.txt
RUN if [ "$INSTALL_AI_DEPS" = "true" ]; then \
        apt-get update \
        && apt-get install -y --no-install-recommends build-essential python3-dev \
        && pip install --no-cache-dir -r /app/requirements-ai.txt \
        && apt-get purge -y build-essential python3-dev \
        && apt-get autoremove -y \
        && rm -rf /var/lib/apt/lists/*; \
    fi

COPY vision-python/ /app/

EXPOSE 8000

CMD ["uvicorn", "app.main:app", "--host", "0.0.0.0", "--port", "8000"]
