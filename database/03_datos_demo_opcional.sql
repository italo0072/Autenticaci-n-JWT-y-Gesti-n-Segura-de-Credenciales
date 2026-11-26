USE biblioteca_jwt;
SET NAMES utf8mb4;

DROP PROCEDURE IF EXISTS cargar_biblioteca_demo_v1;

DELIMITER $$
CREATE PROCEDURE cargar_biblioteca_demo_v1()
carga: BEGIN
    DECLARE v_ana, v_mario, v_libro BIGINT UNSIGNED;
    DECLARE v_hoy DATE;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;
    IF EXISTS (SELECT 1 FROM users WHERE email = 'demo.biblioteca@example.test') THEN
        COMMIT;
        SELECT 'El correo de la demo ya existe. Se omitió la carga.' AS resultado;
        LEAVE carga;
    END IF;

    SET v_hoy = DATE(UTC_TIMESTAMP() - INTERVAL 6 HOUR);

    INSERT INTO users (name, email, password, created_at, updated_at)
    VALUES ('Ana López', 'demo.biblioteca@example.test', '$argon2id$v=19$m=65536,t=3,p=1$qYsHdcWDUgAXf2m30VebRQ$ehThzLr6VFdsODxUHlDWHDDhTgfUlKIfS2IdKw+DPi4', v_hoy - INTERVAL 40 DAY, v_hoy - INTERVAL 40 DAY);
    SET v_ana = LAST_INSERT_ID();

    INSERT INTO users (name, email, password, created_at, updated_at)
    VALUES ('Mario Sánchez', 'demo.turno2@example.test', '$argon2id$v=19$m=65536,t=3,p=1$BRWtOUlwx3H2zZC0/GSNjg$viRtE6x5+o4NOOoN4IOBfYYzIXEsPkIsNauye3+kpqE', v_hoy - INTERVAL 40 DAY, v_hoy - INTERVAL 40 DAY);
    SET v_mario = LAST_INSERT_ID();

    INSERT INTO books (title, author, is_on_loan, created_at, updated_at)
    VALUES ('Cuentos de barro', 'Salarrué', TRUE, v_hoy - INTERVAL 30 DAY, v_hoy);
    SET v_libro = LAST_INSERT_ID();
    INSERT INTO loans (book_id, borrower_name, borrower_reference, loaned_at, due_on,
                       returned_at, issued_by, returned_by, created_at, updated_at)
    VALUES (v_libro, 'Lucía Méndez', 'DEMO-L001', v_hoy - INTERVAL 25 DAY, v_hoy - INTERVAL 11 DAY,
            v_hoy - INTERVAL 15 DAY, v_ana, v_mario, v_hoy - INTERVAL 25 DAY, v_hoy - INTERVAL 15 DAY);
    INSERT INTO loans (book_id, borrower_name, borrower_reference, loaned_at, due_on,
                       returned_at, issued_by, returned_by, created_at, updated_at)
    VALUES (v_libro, 'Carlos Rivera', 'DEMO-L002', v_hoy - INTERVAL 4 DAY, v_hoy + INTERVAL 10 DAY,
            NULL, v_mario, NULL, v_hoy - INTERVAL 4 DAY, v_hoy - INTERVAL 4 DAY);

    INSERT INTO books (title, author, is_on_loan, created_at, updated_at)
    VALUES ('Luz negra', 'Álvaro Menen Desleal', TRUE, v_hoy - INTERVAL 30 DAY, v_hoy);
    SET v_libro = LAST_INSERT_ID();
    INSERT INTO loans (book_id, borrower_name, borrower_reference, loaned_at, due_on,
                       returned_at, issued_by, returned_by, created_at, updated_at)
    VALUES (v_libro, 'Gabriela Flores', 'DEMO-L003', v_hoy - INTERVAL 20 DAY, v_hoy - INTERVAL 6 DAY,
            NULL, v_ana, NULL, v_hoy - INTERVAL 20 DAY, v_hoy - INTERVAL 20 DAY);

    INSERT INTO books (title, author, is_on_loan, created_at, updated_at)
    VALUES ('Tierra de infancia', 'Claudia Lars', TRUE, v_hoy - INTERVAL 30 DAY, v_hoy);
    SET v_libro = LAST_INSERT_ID();
    INSERT INTO loans (book_id, borrower_name, borrower_reference, loaned_at, due_on,
                       returned_at, issued_by, returned_by, created_at, updated_at)
    VALUES (v_libro, 'Diego Rivas', 'DEMO-L004', v_hoy - INTERVAL 3 DAY, v_hoy + INTERVAL 11 DAY,
            NULL, v_mario, NULL, v_hoy - INTERVAL 3 DAY, v_hoy - INTERVAL 3 DAY);

    INSERT INTO books (title, author, is_on_loan, created_at, updated_at)
    VALUES ('El dinero maldito', 'Alberto Masferrer', FALSE, v_hoy - INTERVAL 30 DAY, v_hoy);
    SET v_libro = LAST_INSERT_ID();
    INSERT INTO loans (book_id, borrower_name, borrower_reference, loaned_at, due_on,
                       returned_at, issued_by, returned_by, created_at, updated_at)
    VALUES (v_libro, 'Elena Cruz', 'DEMO-L005', v_hoy - INTERVAL 19 DAY, v_hoy - INTERVAL 5 DAY,
            v_hoy - INTERVAL 7 DAY, v_ana, v_mario, v_hoy - INTERVAL 19 DAY, v_hoy - INTERVAL 7 DAY);

    INSERT INTO books (title, author, is_on_loan, created_at, updated_at)
    VALUES ('Cuentos de cipotes', 'Salarrué', FALSE, v_hoy - INTERVAL 30 DAY, v_hoy);
    SET v_libro = LAST_INSERT_ID();
    INSERT INTO loans (book_id, borrower_name, borrower_reference, loaned_at, due_on,
                       returned_at, issued_by, returned_by, created_at, updated_at)
    VALUES (v_libro, 'Lucía Méndez', 'DEMO-L001', v_hoy - INTERVAL 23 DAY, v_hoy - INTERVAL 9 DAY,
            v_hoy - INTERVAL 8 DAY, v_ana, v_mario, v_hoy - INTERVAL 23 DAY, v_hoy - INTERVAL 8 DAY);

    INSERT INTO books (title, author, is_on_loan, created_at, updated_at)
    VALUES ('El principito', 'Antoine de Saint-Exupéry', FALSE, v_hoy - INTERVAL 30 DAY, v_hoy);
    SET v_libro = LAST_INSERT_ID();
    INSERT INTO loans (book_id, borrower_name, borrower_reference, loaned_at, due_on,
                       returned_at, issued_by, returned_by, created_at, updated_at)
    VALUES (v_libro, 'Óscar Molina', 'DEMO-L006', v_hoy - INTERVAL 12 DAY, v_hoy + INTERVAL 2 DAY,
            v_hoy - INTERVAL 2 DAY, v_mario, v_ana, v_hoy - INTERVAL 12 DAY, v_hoy - INTERVAL 2 DAY);

    INSERT INTO books (title, author, is_on_loan, created_at, updated_at)
    VALUES ('La metamorfosis', 'Franz Kafka', FALSE, v_hoy - INTERVAL 30 DAY, v_hoy);
    SET v_libro = LAST_INSERT_ID();
    INSERT INTO loans (book_id, borrower_name, borrower_reference, loaned_at, due_on,
                       returned_at, issued_by, returned_by, created_at, updated_at)
    VALUES (v_libro, 'Diego Rivas', 'DEMO-L004', v_hoy - INTERVAL 17 DAY, v_hoy - INTERVAL 3 DAY,
            v_hoy - INTERVAL 4 DAY, v_mario, v_ana, v_hoy - INTERVAL 17 DAY, v_hoy - INTERVAL 4 DAY);

    INSERT INTO books (title, author, is_on_loan, created_at, updated_at)
    VALUES ('Don Quijote de la Mancha', 'Miguel de Cervantes', FALSE, v_hoy - INTERVAL 30 DAY, v_hoy);

    INSERT INTO books (title, author, is_on_loan, created_at, updated_at)
    VALUES ('La isla del tesoro', 'Robert Louis Stevenson', FALSE, v_hoy - INTERVAL 30 DAY, v_hoy);

    INSERT INTO books (title, author, is_on_loan, created_at, updated_at)
    VALUES ('Las aventuras de Tom Sawyer', 'Mark Twain', FALSE, v_hoy - INTERVAL 30 DAY, v_hoy);
    COMMIT;
    SELECT 'Carga completada: 2 bibliotecarios, 10 ejemplares y 8 préstamos.' AS resultado;
END$$
DELIMITER ;

CALL cargar_biblioteca_demo_v1();
DROP PROCEDURE cargar_biblioteca_demo_v1;
SELECT id, title AS titulo, author AS autor,
       IF(is_on_loan, 'Prestado', 'Disponible') AS disponibilidad
FROM books
WHERE deleted_at IS NULL
ORDER BY title, id;
SELECT b.title AS libro, l.borrower_name AS lector, l.borrower_reference AS carnet,
       l.due_on AS vence, u.name AS entregado_por,
       GREATEST(DATEDIFF(DATE(UTC_TIMESTAMP() - INTERVAL 6 HOUR), l.due_on), 0) AS dias_de_atraso
FROM loans AS l
JOIN books AS b ON b.id = l.book_id
JOIN users AS u ON u.id = l.issued_by
WHERE l.returned_at IS NULL
ORDER BY l.due_on, l.id;
SELECT b.title AS libro, l.borrower_name AS lector, l.loaned_at AS fecha_prestamo,
       l.due_on AS vencimiento, l.returned_at AS fecha_devolucion, u.name AS recibido_por
FROM loans AS l
JOIN books AS b ON b.id = l.book_id
LEFT JOIN users AS u ON u.id = l.returned_by
WHERE l.returned_at IS NOT NULL
ORDER BY l.returned_at DESC, l.id;
