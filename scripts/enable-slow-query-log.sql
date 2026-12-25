-- Jalankan oleh DBA pada MySQL 8; sesuaikan ambang dan lokasi log sesuai kapasitas server.
SET GLOBAL slow_query_log = ON;
SET GLOBAL long_query_time = 0.5;
SET GLOBAL log_queries_not_using_indexes = OFF;
SHOW VARIABLES WHERE Variable_name IN ('slow_query_log','long_query_time','slow_query_log_file');
