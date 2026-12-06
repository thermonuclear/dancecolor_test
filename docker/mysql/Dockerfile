FROM mysql:8.0

# Таблицы часовых поясов генерируются на этапе сборки, чтобы SQL работал в Europe/Moscow.
# Явный USE mysql нужен: entrypoint выполняет init-скрипты в БД MYSQL_DATABASE.
RUN { echo 'USE mysql;'; mysql_tzinfo_to_sql /usr/share/zoneinfo; } > /docker-entrypoint-initdb.d/00-timezone.sql

COPY conf.d/timezone.cnf /etc/mysql/conf.d/timezone.cnf
