# Apuntes Docker + PHP + MySQL + Nginx

## 1️⃣ Docker básico

- `docker ps` : lista contenedores corriendo
- `docker ps -a` : lista todos los contenedores
- `docker images` : lista imágenes
- `docker pull <imagen>` : descargar imagen
- `docker run -it <imagen> bash` : iniciar contenedor e ingresar
- `docker exec -it <contenedor> bash` : entrar a un contenedor en ejecución
- `docker stop <contenedor>` : detener contenedor
- `docker start <contenedor>` : iniciar contenedor detenido
- `docker rm <contenedor>` : eliminar contenedor
- `docker rmi <imagen>` : eliminar imagen

## 2️⃣ Docker Compose

- `docker-compose up -d` : levantar contenedores
- `docker-compose down` : detener y eliminar contenedores, redes y volúmenes
- `docker-compose restart` : reiniciar contenedores
- `docker-compose logs -f` : ver logs en tiempo real
- `docker-compose exec <servicio> bash` : entrar al contenedor de un servicio específico
- `docker-compose build` : construir imágenes según Dockerfile

## 3️⃣ MySQL (dentro de Docker)

- `docker exec -it <mysql_contenedor> mysql -u root -p` : abrir terminal MySQL
- `SHOW DATABASES;` : ver bases de datos
- `USE <nombre_db>;` : seleccionar base de datos
- `CREATE DATABASE <nombre_db>;` : crear base
- `CREATE USER '<user>'@'%' IDENTIFIED BY '<password>';` : crear usuario
- `GRANT ALL PRIVILEGES ON <db>.* TO '<user>'@'%';` : dar permisos
- `SHOW TABLES;` : ver tablas
- `EXIT;` : salir de MySQL

## 4️⃣ PHP

- `php -v` : versión de PHP
- `php -m` : extensiones instaladas
- `docker-php-ext-install mysqli pdo pdo_mysql` : instalar extensiones de MySQL
- `php test.php` : ejecutar script PHP
- `docker-compose restart php` : reiniciar contenedor PHP

## 5️⃣ Nginx

- `nginx -s reload` : recargar configuración
- `nginx -t` : verificar configuración
- `docker-compose restart nginx` : reiniciar Nginx

## configuracion

## accedo a las replicas

docker exec -it mysql-master1 mysql -uroot -proot
docker exec -it mysql-master2 mysql -uroot -proot
docker exec -it mysql-slave mysql -uroot -proot

## MUESTRA LOS LOGS DE LOS MASTERS

---ejemplo: 000003
SHOW BINARY LOG STATUS\G

## asinacion de usuarios cada uno de los replicas

## MASTER1

docker exec -it mysql-master1 mysql -uroot -proot -e "
CREATE USER IF NOT EXISTS 'repl'@'%' IDENTIFIED BY 'replpass';
GRANT REPLICATION SLAVE ON *.* TO 'repl'@'%';
FLUSH PRIVILEGES;

## MASTER2

docker exec -it mysql-master2 mysql -uroot -proot -e "
CREATE USER IF NOT EXISTS 'repl'@'%' IDENTIFIED BY 'replpass';
GRANT REPLICATION SLAVE ON *.* TO 'repl'@'%';
FLUSH PRIVILEGES;

## configuracion de replicas

## En mysql-master1 (para replicar desde master2)

CHANGE REPLICATION SOURCE TO
  SOURCE_HOST='mysql-master2',
  SOURCE_USER='repl',
  SOURCE_PASSWORD='replpass',
  SOURCE_LOG_FILE='mysql-bin.000003',
  SOURCE_LOG_POS=857,
  SOURCE_PORT=3306,
  GET_SOURCE_PUBLIC_KEY=1;
START REPLICA;

## En mysql-master2 (para replicar desde master1)

CHANGE REPLICATION SOURCE TO
  SOURCE_HOST='mysql-master1',
  SOURCE_USER='repl',
  SOURCE_PASSWORD='replpass',
  SOURCE_LOG_FILE='mysql-bin.000003',
  SOURCE_LOG_POS=857,
  SOURCE_PORT=3306,
  GET_SOURCE_PUBLIC_KEY=1;
START REPLICA;

## En mysql-slave para replicar de ambos masters

STOP REPLICA;
RESET REPLICA ALL;

CHANGE REPLICATION SOURCE TO
  SOURCE_HOST='mysql-master1',
  SOURCE_USER='repl',
  SOURCE_PASSWORD='replpass',
  SOURCE_LOG_FILE='mysql-bin.000003',
  SOURCE_LOG_POS=857,
  SOURCE_PORT=3306,
  GET_SOURCE_PUBLIC_KEY=1
  FOR CHANNEL 'master1';

CHANGE REPLICATION SOURCE TO
  SOURCE_HOST='mysql-master2',
  SOURCE_USER='repl',
  SOURCE_PASSWORD='replpass',
  SOURCE_LOG_FILE='mysql-bin.000003',
  SOURCE_LOG_POS=857,
  SOURCE_PORT=3306,
  GET_SOURCE_PUBLIC_KEY=1
  FOR CHANNEL 'master2';

START REPLICA FOR CHANNEL 'master1';
START REPLICA FOR CHANNEL 'master2';

START REPLICA;

STOP REPLICA;

CHANGE REPLICATION SOURCE TO
  SOURCE_HOST='mysql-master2',
  SOURCE_USER='repl',
  SOURCE_PASSWORD='replpass',
  SOURCE_PORT=3306,
  SOURCE_LOG_FILE='mysql-bin.000010',
  SOURCE_LOG_POS=486,
  GET_SOURCE_PUBLIC_KEY=1;

START REPLICA;

## Verificacion del estado de replicación

## entre masters

docker exec -it mysql-master1 mysql -uroot -proot -e "SHOW REPLICA STATUS\G"
docker exec -it mysql-master2 mysql -uroot -proot -e "SHOW REPLICA STATUS\G"

## slave con los masters

docker exec -it mysql-slave mysql -uroot -proot -e "SHOW REPLICA STATUS FOR CHANNEL 'master1'\G"
docker exec -it mysql-slave mysql -uroot -proot -e "SHOW REPLICA STATUS FOR CHANNEL 'master2'\G"

--ejm:
Replica_IO_Running: Yes
Replica_SQL_Running: Yes

## configuracion de proxysql

## configuracion de usuarios

## proxySql

-- Crea el usuario de nuevo
INSERT INTO mysql_users (username, password, default_hostgroup, transaction_persistent) VALUES
('appuser', 'apppass', 20, 1);

LOAD MYSQL USERS TO RUNTIME;
SAVE MYSQL USERS TO DISK;

## MASTER(1)

docker exec -it mysql-master1 mysql -uroot -proot -e "
CREATE USER IF NOT EXISTS 'appuser'@'%' IDENTIFIED BY 'apppass';
GRANT ALL PRIVILEGES ON landing_db.* TO 'appuser'@'%';
FLUSH PRIVILEGES;
"

## MASTER(2)

docker exec -it mysql-master2 mysql -uroot -proot -e "
CREATE USER IF NOT EXISTS 'appuser'@'%' IDENTIFIED BY 'apppass';
GRANT ALL PRIVILEGES ON landing_db.* TO 'appuser'@'%';
FLUSH PRIVILEGES;
"

## SLAVE

docker exec -it mysql-slave mysql -uroot -proot -e "
CREATE USER IF NOT EXISTS 'appuser'@'%' IDENTIFIED BY 'apppass';
GRANT ALL PRIVILEGES ON landing_db.* TO 'appuser'@'%';
FLUSH PRIVILEGES;
"

## configuracion de hostgroups 10 & 20

-- Grupo de escritura (writers)
INSERT INTO mysql_servers (hostgroup_id, hostname, port, max_connections) VALUES
(10, 'mysql-master1', 3306, 100),
(10, 'mysql-master2', 3306, 100);

-- Grupo de lectura (readers)
INSERT INTO mysql_servers (hostgroup_id, hostname, port, max_connections) VALUES
(20, 'mysql-slave', 3306, 100),
(20, 'mysql-master1', 3306, 100),
(20, 'mysql-master2', 3306, 100);

## reglas de query

-- Todas las SELECT → readers
INSERT INTO mysql_query_rules (rule_id, active, match_pattern, destination_hostgroup, apply) VALUES
(1, 1, '^SELECT', 20, 1);

-- Todas las escrituras → writers
INSERT INTO mysql_query_rules (rule_id, active, match_pattern, destination_hostgroup, apply) VALUES
(2, 1, '^(INSERT|UPDATE|DELETE|REPLACE|CALL|CREATE|DROP|ALTER)', 10, 1);

LOAD MYSQL QUERY RULES TO RUNTIME;
SAVE MYSQL QUERY RULES TO DISK;

## prioridades de lectura

UPDATE mysql_servers SET weight=100 WHERE hostgroup_id=20 AND hostname='mysql-slave';
UPDATE mysql_servers SET weight=50 WHERE hostgroup_id=20 AND hostname='mysql-master1';
UPDATE mysql_servers SET weight=50 WHERE hostgroup_id=20 AND hostname='mysql-master2';

LOAD MYSQL SERVERS TO RUNTIME;
SAVE MYSQL SERVERS TO DISK;

## verificar

-- Ver servidores
SELECT hostgroup_id, hostname, port, status, weight FROM mysql_servers;

-- Ver reglas
SELECT rule_id, match_pattern, destination_hostgroup FROM mysql_query_rules;

## notes

docker-compose down
rm -rf ./mysql-master1-data
rm -rf ./mysql-master2-data
rm -rf ./mysql-slave-data
docker-compose up -d

USE landing_db;
SELECT * FROM usuarios;

docker exec -it mysql-master1 mysql -uroot -proot -e "SHOW BINARY LOG STATUS\G"
docker exec -it mysql-master2 mysql -uroot -proot -e "SHOW BINARY LOG STATUS\G"

LISTO AHROA LAS 3 ESTAN REPLICANDO CORRECTAMENTE, AHORA LO SIGUIENTE ES QUE VAMOS A CONFIGURAR EL PROXYSQL PARA BALANCEAR LA CARGA, LOS MASTERS SON DE ESCRITURA Y LECTURA, Y EL SLAVE SOLO DE LECTURA, SI EL SLAVE CAE, LOS MASTERS TOMARAN DE LECTURA Y DE ESCRITURA, ESO YA MANEJA POR EJMPLO UNO DE ESCRITURA Y EL OTRO DE LECTURA PEUDE SER, AHORA SI UNO DE LOS MASTERS CAE EL DE ESCRITURA TOMARA SOLO EL MASTER QUE QUEDO, Y SI TAMBIEN CAE EL SLAVE, EL UNICO MASTER SE ENCARGAR DE TODO.
