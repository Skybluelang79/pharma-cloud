# All-in-one Hugging Face Docker Space: Django API + PHP UI behind nginx on port 7860.
# Docs: https://huggingface.co/docs/hub/spaces-sdks-docker
# Build context must be the repository root and this file must be copied to the Space root as Dockerfile.
FROM python:3.12-slim

ENV PYTHONDONTWRITEBYTECODE=1 \
    PYTHONUNBUFFERED=1 \
    PORT=7860

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        nginx \
        php-fpm \
        php-curl \
        supervisor \
    && rm -rf /var/lib/apt/lists/*

RUN useradd -m -u 1000 user

WORKDIR /app

COPY backend/requirements/base.txt /app/requirements/base.txt
COPY backend/requirements/prod.txt /app/requirements/prod.txt
RUN pip install --no-cache-dir -r /app/requirements/prod.txt

COPY --chown=user:user backend /app
COPY --chown=user:user frontend /var/www/html

COPY deploy/huggingface/nginx.conf /etc/nginx/nginx.conf
COPY deploy/huggingface/php-fpm.conf /opt/pharma/php-fpm.conf
COPY deploy/huggingface/php-fpm-pool.conf /opt/pharma/php-fpm-pool.conf
COPY deploy/huggingface/supervisord.conf /opt/pharma/supervisord.conf
COPY deploy/huggingface/entrypoint.sh /opt/pharma/entrypoint.sh

RUN chmod +x /opt/pharma/entrypoint.sh \
    && mkdir -p /app/staticfiles /app/media \
    && chown -R user:user /app /var/www/html /opt/pharma

USER user
EXPOSE 7860

ENTRYPOINT ["/opt/pharma/entrypoint.sh"]
CMD ["supervisord", "-c", "/opt/pharma/supervisord.conf"]
