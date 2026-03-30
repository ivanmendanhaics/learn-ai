-- Cria usuários
CREATE USER n8nuser WITH PASSWORD 'n8npwd';
CREATE USER evouser WITH PASSWORD 'evopwd';

-- Atualiza a versão da collation
ALTER DATABASE template1 REFRESH COLLATION VERSION;

-- Cria bancos
CREATE DATABASE n8ndb OWNER n8nuser;
CREATE DATABASE evodb OWNER evouser;

-- Atualiza a versão da collation
ALTER DATABASE template1 REFRESH COLLATION VERSION;

-- Concede privilégios
GRANT ALL PRIVILEGES ON DATABASE n8ndb TO n8nuser;
GRANT ALL PRIVILEGES ON DATABASE evodb TO evouser;
