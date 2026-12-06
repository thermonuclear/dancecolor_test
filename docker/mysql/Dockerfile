FROM mysql:8.0

# Таблицы часовых поясов генерируются на этапе сборки, чтобы SQL работал в Europe/Moscow.
RUN mysql_tzinfo_to_sql /usr/share/zoneinfo > /docker-entrypoint-initdb.d/00-timezone.sql

COPY conf.d/timezone.cnf /etc/mysql/conf.d/timezone.cnf
