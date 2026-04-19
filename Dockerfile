FROM php:8.2-apache

# Install Python and pip
RUN apt-get update && apt-get install -y \
    python3 \
    python3-pip \
    python3-venv \
    default-mysql-client \
    && rm -rf /var/lib/apt/lists/*

# Install required PHP extensions for MySQL
RUN docker-php-ext-install mysqli pdo pdo_mysql

# Enable Apache mod_rewrite
RUN a2enmod rewrite

# Copy project files into the apache directory
COPY . /var/www/html/

# Set up Python virtual environment and install requirements
# (We use a venv to avoid externally-managed-environment warnings in Debian)
RUN python3 -m venv /opt/venv
ENV PATH="/opt/venv/bin:$PATH"
RUN pip install --no-cache-dir -r /var/www/html/requirements.txt

# Create a wrapper script so PHP can just call 'python3' and use the venv
RUN ln -s /opt/venv/bin/python3 /usr/local/bin/python

# Change ownership of web files
RUN chown -R www-data:www-data /var/www/html/

# Expose port (Render uses port 80 or 10000 automatically, apache listens on 80)
EXPOSE 80
