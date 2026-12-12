<?php
declare(strict_types=1);

namespace TallerAbierto\Portal;

use TallerAbierto\Core\Db;
use TallerAbierto\Core\Texto;

final class Repositorio
{
    /** @return array<int,array<string,mixed>> */
    public function oficios(?string $categoria = null): array
    {
        $sql = "SELECT o.id, o.slug, o.nombre, o.descripcion, o.categoria, o.propuesto,
                       COUNT(t.id) FILTER (WHERE t.estado = 'publicado') AS talleres
                FROM directorio.oficios o
                LEFT JOIN directorio.talleres t ON t.oficio_id = o.id
                WHERE o.activo";
        $params = [];
        if ($categoria !== null && $categoria !== '') {
            $sql .= ' AND o.categoria = :categoria';
            $params['categoria'] = $categoria;
        }
        $sql .= ' GROUP BY o.id ORDER BY o.orden, o.nombre';
        return Db::todos($sql, $params);
    }

    /** @return array<int,array<string,mixed>> */
    public function oficiosAdmin(): array
    {
        return Db::todos(
            "SELECT o.*, COUNT(t.id) FILTER (WHERE t.estado = 'publicado') AS talleres,
                    COUNT(t.id) AS total_talleres
             FROM directorio.oficios o
             LEFT JOIN directorio.talleres t ON t.oficio_id = o.id
             GROUP BY o.id
             ORDER BY o.propuesto DESC, o.activo DESC, o.categoria, o.nombre"
        );
    }

    public function contarOficiosPendientes(): int
    {
        $fila = Db::uno("SELECT COUNT(*) AS n FROM directorio.oficios WHERE NOT activo OR propuesto");
        return (int) ($fila['n'] ?? 0);
    }

    public function activarOficio(int $id, bool $activo): void
    {
        Db::ejecutar('UPDATE directorio.oficios SET activo = :activo, propuesto = false WHERE id = :id', ['activo' => $activo ? 'true' : 'false', 'id' => $id]);
    }

    /** @return array{id:int,slug:string,activo:bool} */
    public function crearOficio(string $nombre, string $categoria, string $descripcion = ''): array
    {
        $existente = Db::uno(
            'SELECT id, slug, activo FROM directorio.oficios WHERE lower(nombre) = lower(:nombre) LIMIT 1',
            ['nombre' => $nombre]
        );
        if ($existente !== null) {
            return ['id' => (int) $existente['id'], 'slug' => (string) $existente['slug'], 'activo' => (bool) $existente['activo']];
        }
        $base = Texto::slug($nombre);
        $slug = $base;
        $n = 2;
        while (Db::uno('SELECT 1 FROM directorio.oficios WHERE slug = :slug', ['slug' => $slug]) !== null) {
            $slug = $base . '-' . $n++;
        }
        $max = Db::uno('SELECT COALESCE(MAX(orden), 0) AS n FROM directorio.oficios');
        $orden = (int) ($max['n'] ?? 0) + 1;
        $id = Db::insertar(
            "INSERT INTO directorio.oficios (slug, nombre, descripcion, categoria, icono, orden, activo, propuesto)
             VALUES (:slug, :nombre, :descripcion, :categoria, '', :orden, false, true)",
            ['slug' => $slug, 'nombre' => $nombre, 'descripcion' => $descripcion, 'categoria' => $categoria, 'orden' => $orden]
        );
        return ['id' => $id, 'slug' => $slug, 'activo' => false];
    }

    /** @return array<int,array<string,mixed>> */
    public function destacados(int $limite = 6): array
    {
        return Db::todos(
            "SELECT t.*, o.nombre AS oficio, o.slug AS oficio_slug
             FROM directorio.talleres t
             JOIN directorio.oficios o ON o.id = t.oficio_id
             WHERE t.estado = 'publicado'
             ORDER BY t.destacado DESC, t.verificado DESC, t.rating DESC, t.resenas_count DESC
             LIMIT :limite",
            ['limite' => $limite]
        );
    }

    /** @return array{0:string,1:array<string,mixed>} */
    private function condicionesBusqueda(string $q, string $oficio, string $colonia, bool $soloVerificados): array
    {
        $condiciones = ["t.estado = 'publicado'"];
        $parametros = [];
        if ($q !== '') {
            $condiciones[] = "(unaccent(lower(t.nombre || ' ' || t.descripcion || ' ' || t.colonia)) LIKE unaccent(lower(:q))
                              OR unaccent(lower(o.nombre)) LIKE unaccent(lower(:q)))";
            $parametros['q'] = '%' . $q . '%';
        }
        if ($oficio !== '') {
            $condiciones[] = 'o.slug = :oficio';
            $parametros['oficio'] = $oficio;
        }
        if ($colonia !== '') {
            $condiciones[] = 'unaccent(lower(t.colonia)) LIKE unaccent(lower(:colonia))';
            $parametros['colonia'] = '%' . $colonia . '%';
        }
        if ($soloVerificados) {
            $condiciones[] = 't.verificado = true';
        }
        return [implode(' AND ', $condiciones), $parametros];
    }

    /** @return array<int,array<string,mixed>> */
    public function buscar(string $q = '', string $oficio = '', string $colonia = '', bool $soloVerificados = false, int $limite = 12, int $offset = 0): array
    {
        [$where, $parametros] = $this->condicionesBusqueda($q, $oficio, $colonia, $soloVerificados);
        $parametros['limite'] = $limite;
        $parametros['offset'] = $offset;
        $sql = "SELECT t.*, o.nombre AS oficio, o.slug AS oficio_slug
                FROM directorio.talleres t
                JOIN directorio.oficios o ON o.id = t.oficio_id
                WHERE " . $where . "
                ORDER BY t.destacado DESC, t.verificado DESC, t.rating DESC, t.resenas_count DESC
                LIMIT :limite OFFSET :offset";
        return Db::todos($sql, $parametros);
    }

    public function contarBusqueda(string $q = '', string $oficio = '', string $colonia = '', bool $soloVerificados = false): int
    {
        [$where, $parametros] = $this->condicionesBusqueda($q, $oficio, $colonia, $soloVerificados);
        $fila = Db::uno(
            "SELECT COUNT(*) AS n FROM directorio.talleres t JOIN directorio.oficios o ON o.id = t.oficio_id WHERE " . $where,
            $parametros
        );
        return (int) ($fila['n'] ?? 0);
    }

    /** @return array<string,mixed>|null */
    public function porSlug(string $slug): ?array
    {
        return Db::uno(
            "SELECT t.*, o.nombre AS oficio, o.slug AS oficio_slug, o.descripcion AS oficio_descripcion
             FROM directorio.talleres t
             JOIN directorio.oficios o ON o.id = t.oficio_id
             WHERE t.slug = :slug AND t.estado IN ('publicado','pendiente')
             LIMIT 1",
            ['slug' => $slug]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function servicios(int $tallerId): array
    {
        return Db::todos(
            'SELECT nombre, precio_desde_centavos, unidad FROM directorio.servicios WHERE taller_id = :id ORDER BY orden, id',
            ['id' => $tallerId]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function resenas(int $tallerId): array
    {
        return Db::todos(
            'SELECT autor_nombre, calificacion, texto, creado_en FROM directorio.resenas WHERE taller_id = :id ORDER BY creado_en DESC LIMIT 12',
            ['id' => $tallerId]
        );
    }

    public function contarTalleresPublicados(): int
    {
        $fila = Db::uno("SELECT COUNT(*) AS n FROM directorio.talleres WHERE estado = 'publicado'");
        return (int) ($fila['n'] ?? 0);
    }

    /** @return array<int,array<string,mixed>> */
    public function colonias(): array
    {
        return Db::todos(
            "SELECT colonia, COUNT(*) AS n FROM directorio.talleres WHERE estado = 'publicado' GROUP BY colonia ORDER BY n DESC, colonia LIMIT 30"
        );
    }

    /**
     * @param array{nombre:string,slug:string,oficio_id:int,descripcion:string,colonia:string,municipio:string,whatsapp:string,correo:string} $datos
     */
    /** @return array{id:int,slug:string} */
    public function crearTaller(array $datos): array
    {
        $base = $datos['slug'];
        $slug = $base;
        $n = 2;
        while (Db::uno('SELECT 1 FROM directorio.talleres WHERE slug = :slug', ['slug' => $slug]) !== null) {
            $slug = $base . '-' . $n++;
        }
        $id = Db::insertar(
            "INSERT INTO directorio.talleres
                (slug, nombre, responsable, oficio_id, descripcion, colonia, municipio, whatsapp, correo, estado, es_demo)
             VALUES (:slug, :nombre, :responsable, :oficio_id, :descripcion, :colonia, :municipio, :whatsapp, :correo, 'pendiente', false)",
            [
                'slug' => $slug,
                'nombre' => $datos['nombre'],
                'responsable' => $datos['responsable'] ?? $datos['nombre'],
                'oficio_id' => $datos['oficio_id'],
                'descripcion' => $datos['descripcion'],
                'colonia' => $datos['colonia'],
                'municipio' => $datos['municipio'],
                'whatsapp' => $datos['whatsapp'],
                'correo' => $datos['correo'],
            ]
        );
        return ['id' => $id, 'slug' => $slug];
    }

    public function registrarContacto(int $tallerId, string $nombre, string $telefono, string $mensaje, string $origen): void
    {
        $ipHash = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|tallerabierto');
        Db::ejecutar(
            'INSERT INTO directorio.contactos (taller_id, nombre, telefono, mensaje, origen, ip_hash)
             VALUES (:taller_id, :nombre, :telefono, :mensaje, :origen, :ip_hash)',
            [
                'taller_id' => $tallerId,
                'nombre' => $nombre,
                'telefono' => $telefono,
                'mensaje' => $mensaje,
                'origen' => $origen,
                'ip_hash' => $ipHash,
            ]
        );
    }

    /** @return array{pendientes:int,publicados:int,contactos:int,resenas:int} */
    public function stats(): array
    {
        $fila = Db::uno(
            "SELECT
                (SELECT COUNT(*) FROM directorio.talleres WHERE estado = 'pendiente') AS pendientes,
                (SELECT COUNT(*) FROM directorio.talleres WHERE estado = 'publicado') AS publicados,
                (SELECT COUNT(*) FROM directorio.contactos) AS contactos,
                (SELECT COUNT(*) FROM directorio.resenas) AS resenas"
        );
        return array_map('intval', $fila ?? ['pendientes'=>0,'publicados'=>0,'contactos'=>0,'resenas'=>0]);
    }

    /** @return array<int,array<string,mixed>> */
    public function talleresAdmin(string $estado = 'todos'): array
    {
        $condiciones = [];
        $parametros = [];
        if (in_array($estado, ['pendiente', 'publicado', 'pausado', 'rechazado'], true)) {
            $condiciones[] = 't.estado = :estado';
            $parametros['estado'] = $estado;
        }
        $where = $condiciones === [] ? '' : 'WHERE ' . implode(' AND ', $condiciones);
        return Db::todos(
            "SELECT t.*, o.nombre AS oficio
             FROM directorio.talleres t
             JOIN directorio.oficios o ON o.id = t.oficio_id
             {$where}
             ORDER BY CASE WHEN t.estado = 'pendiente' THEN 0 ELSE 1 END, t.creado_en DESC
             LIMIT 200",
            $parametros
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function contactosAdmin(int $limite = 100): array
    {
        return Db::todos(
            "SELECT c.*, t.nombre AS taller, t.slug AS taller_slug
             FROM directorio.contactos c
             JOIN directorio.talleres t ON t.id = c.taller_id
             ORDER BY c.creado_en DESC
             LIMIT :limite",
            ['limite' => $limite]
        );
    }

    public function cambiarEstado(int $id, string $estado): void
    {
        Db::ejecutar('UPDATE directorio.talleres SET estado = :estado WHERE id = :id', ['estado' => $estado, 'id' => $id]);
    }

    public function alternarVerificado(int $id): void
    {
        Db::ejecutar('UPDATE directorio.talleres SET verificado = NOT verificado WHERE id = :id', ['id' => $id]);
    }

    /** @return array<string,mixed>|null */
    public function oficioPorSlug(string $slug): ?array
    {
        return Db::uno(
            "SELECT o.*,
                    (SELECT COUNT(*) FROM directorio.talleres t WHERE t.oficio_id = o.id AND t.estado = 'publicado') AS talleres
             FROM directorio.oficios o
             WHERE o.slug = :slug AND o.activo
             LIMIT 1",
            ['slug' => $slug]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function talleresPorOficio(string $slug): array
    {
        return Db::todos(
            "SELECT t.*, o.nombre AS oficio, o.slug AS oficio_slug
             FROM directorio.talleres t
             JOIN directorio.oficios o ON o.id = t.oficio_id
             WHERE o.slug = :slug AND t.estado = 'publicado'
             ORDER BY t.destacado DESC, t.verificado DESC, t.rating DESC
             LIMIT 60",
            ['slug' => $slug]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function talleresSitemap(): array
    {
        return Db::todos(
            "SELECT slug, creado_en FROM directorio.talleres WHERE estado = 'publicado' AND es_demo = false ORDER BY creado_en DESC LIMIT 5000"
        );
    }

    /** @return array<int,string> */
    public function oficiosSitemap(): array
    {
        return array_column(Db::todos(
            "SELECT o.slug FROM directorio.oficios o
             WHERE o.activo
               AND EXISTS (SELECT 1 FROM directorio.talleres t WHERE t.oficio_id = o.id AND t.estado = 'publicado')
             ORDER BY o.orden"
        ), 'slug');
    }

    /** @return array<int,array<string,mixed>> */
    public function mapaTalleres(): array
    {
        return Db::todos(
            "SELECT t.slug, t.nombre, t.colonia, t.municipio, t.lat, t.lng, t.rating, t.resenas_count, o.nombre AS oficio
             FROM directorio.talleres t
             JOIN directorio.oficios o ON o.id = t.oficio_id
             WHERE t.estado = 'publicado' AND t.lat IS NOT NULL AND t.lng IS NOT NULL
             ORDER BY t.destacado DESC, t.rating DESC
             LIMIT 80"
        );
    }

    public function incrementarVista(int $id): void
    {
        Db::ejecutar('UPDATE directorio.talleres SET vistas = vistas + 1 WHERE id = :id', ['id' => $id]);
    }

    /** @return array<string,mixed>|null */
    public function porCorreo(string $correo): ?array
    {
        return Db::uno(
            "SELECT t.*, o.nombre AS oficio, o.slug AS oficio_slug
             FROM directorio.talleres t
             JOIN directorio.oficios o ON o.id = t.oficio_id
             WHERE lower(t.correo) = lower(:correo) AND t.estado IN ('publicado','pendiente')
             ORDER BY t.creado_en DESC LIMIT 1",
            ['correo' => $correo]
        );
    }

    public function crearAcceso(string $correo): string
    {
        $token = bin2hex(random_bytes(32));
        Db::insertar(
            "INSERT INTO operacion.accesos (correo, token_hash, expira_en) VALUES (:correo, :hash, now() + interval '30 minutes')",
            ['correo' => mb_strtolower(trim($correo)), 'hash' => hash('sha256', $token)]
        );
        return $token;
    }

    /** @return array<string,mixed>|null */
    public function consumirAcceso(string $token): ?array
    {
        $hash = hash('sha256', $token);
        $fila = Db::uno(
            "SELECT a.id, a.correo FROM operacion.accesos a
             WHERE a.token_hash = :hash AND a.usado_en IS NULL AND a.expira_en > now()
             LIMIT 1",
            ['hash' => $hash]
        );
        if ($fila === null) {
            return null;
        }
        Db::ejecutar('UPDATE operacion.accesos SET usado_en = now() WHERE id = :id', ['id' => $fila['id']]);
        return $this->porCorreo((string) $fila['correo']);
    }

    /** @return array<string,mixed> */
    public function resumenPanel(int $tallerId): array
    {
        $contactos = Db::uno(
            "SELECT COUNT(*) AS total,
                    COUNT(*) FILTER (WHERE estado = 'nueva') AS nuevas,
                    COUNT(*) FILTER (WHERE estado = 'cerrada') AS cerradas
             FROM directorio.contactos WHERE taller_id = :id",
            ['id' => $tallerId]
        ) ?? [];
        $resenas = Db::uno(
            'SELECT COUNT(*) AS total, COALESCE(AVG(calificacion), 0) AS promedio FROM directorio.resenas WHERE taller_id = :id',
            ['id' => $tallerId]
        ) ?? [];
        $vistas = Db::uno('SELECT vistas FROM directorio.talleres WHERE id = :id', ['id' => $tallerId]);
        return [
            'contactos' => (int) ($contactos['total'] ?? 0),
            'nuevas' => (int) ($contactos['nuevas'] ?? 0),
            'cerradas' => (int) ($contactos['cerradas'] ?? 0),
            'resenas' => (int) ($resenas['total'] ?? 0),
            'promedio' => round((float) ($resenas['promedio'] ?? 0), 1),
            'vistas' => (int) ($vistas['vistas'] ?? 0),
        ];
    }

    /** @return array<int,array<string,mixed>> */
    public function contactosTaller(int $tallerId): array
    {
        return Db::todos(
            'SELECT id, nombre, telefono, mensaje, estado, creado_en FROM directorio.contactos WHERE taller_id = :id ORDER BY creado_en DESC LIMIT 100',
            ['id' => $tallerId]
        );
    }

    public function cambiarEstadoContacto(int $contactoId, int $tallerId, string $estado): void
    {
        if (!in_array($estado, ['nueva', 'contactada', 'cerrada'], true)) {
            return;
        }
        Db::ejecutar(
            'UPDATE directorio.contactos SET estado = :estado WHERE id = :id AND taller_id = :taller',
            ['estado' => $estado, 'id' => $contactoId, 'taller' => $tallerId]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function resenasTaller(int $tallerId): array
    {
        return Db::todos(
            'SELECT id, autor_nombre, calificacion, texto, trabajo, respuesta, verificada, creado_en FROM directorio.resenas WHERE taller_id = :id ORDER BY creado_en DESC LIMIT 50',
            ['id' => $tallerId]
        );
    }

    public function responderResena(int $resenaId, int $tallerId, string $respuesta): void
    {
        Db::ejecutar(
            'UPDATE directorio.resenas SET respuesta = :respuesta WHERE id = :id AND taller_id = :taller',
            ['respuesta' => $respuesta, 'id' => $resenaId, 'taller' => $tallerId]
        );
    }

    /** @param array<string,mixed> $datos */
    public function actualizarPerfil(int $tallerId, array $datos): void
    {
        Db::ejecutar(
            "UPDATE directorio.talleres SET
                responsable = :responsable,
                descripcion = :descripcion,
                whatsapp = :whatsapp,
                colonia = :colonia,
                municipio = :municipio,
                horario = :horario,
                precio_desde_centavos = :precio
             WHERE id = :id",
            [
                'responsable' => $datos['responsable'],
                'descripcion' => $datos['descripcion'],
                'whatsapp' => $datos['whatsapp'],
                'colonia' => $datos['colonia'],
                'municipio' => $datos['municipio'],
                'horario' => $datos['horario'],
                'precio' => $datos['precio'],
                'id' => $tallerId,
            ]
        );
    }

    /** @return array<string,mixed>|null */
    public function porId(int $id): ?array
    {
        return Db::uno(
            "SELECT t.*, o.nombre AS oficio, o.slug AS oficio_slug
             FROM directorio.talleres t
             JOIN directorio.oficios o ON o.id = t.oficio_id
             WHERE t.id = :id LIMIT 1",
            ['id' => $id]
        );
    }

    public function activarOficioDeTaller(int $tallerId): void
    {
        Db::ejecutar(
            "UPDATE directorio.oficios SET activo = true, propuesto = false
             WHERE id = (SELECT oficio_id FROM directorio.talleres WHERE id = :id)",
            ['id' => $tallerId]
        );
    }

    public function crearTokenVerificacion(int $tallerId): string
    {
        $token = bin2hex(random_bytes(32));
        Db::ejecutar(
            "UPDATE directorio.talleres
             SET token_verificacion_hash = :hash,
                 token_verificacion_expira = now() + interval '48 hours'
             WHERE id = :id",
            ['hash' => hash('sha256', $token), 'id' => $tallerId]
        );
        return $token;
    }

    /** @return array<string,mixed>|null */
    public function verificarCorreo(string $token): ?array
    {
        $fila = Db::uno(
            "SELECT id, estado FROM directorio.talleres
             WHERE token_verificacion_hash = :hash
               AND token_verificacion_expira > now()
               AND correo_verificado_en IS NULL
             LIMIT 1",
            ['hash' => hash('sha256', $token)]
        );
        if ($fila === null) {
            return null;
        }
        $estado = $fila['estado'] === 'pendiente' ? 'publicado' : $fila['estado'];
        Db::ejecutar(
            "UPDATE directorio.talleres
             SET correo_verificado_en = now(),
                 token_verificacion_hash = NULL,
                 token_verificacion_expira = NULL,
                 estado = :estado
             WHERE id = :id",
            ['estado' => $estado, 'id' => $fila['id']]
        );
        return $this->porId((int) $fila['id']);
    }

    public function reenviarVerificacion(int $tallerId): ?string
    {
        $taller = $this->porId($tallerId);
        if ($taller === null || empty($taller['correo'])) {
            return null;
        }
        return $this->crearTokenVerificacion($tallerId);
    }

    public function perfilReciente(string $whatsapp, string $correo): bool
    {
        $fila = Db::uno(
            "SELECT 1 AS existe FROM directorio.talleres
             WHERE (whatsapp = :whatsapp OR lower(correo) = lower(:correo))
               AND creado_en > now() - interval '24 hours'
             LIMIT 1",
            ['whatsapp' => $whatsapp, 'correo' => $correo]
        );
        return $fila !== null;
    }

    public function actualizarFoto(int $tallerId, string $ruta): void
    {
        Db::ejecutar('UPDATE directorio.talleres SET foto = :foto WHERE id = :id', ['foto' => $ruta, 'id' => $tallerId]);
    }

    public function actualizarLogo(int $tallerId, string $ruta): void
    {
        Db::ejecutar('UPDATE directorio.talleres SET logo = :logo WHERE id = :id', ['logo' => $ruta, 'id' => $tallerId]);
    }
}
