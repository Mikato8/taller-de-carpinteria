<?php

declare(strict_types=1);

namespace App\Domain\Diagnostico;

use App\Core\Database;
use App\Domain\Biblioteca\Asistente;
use App\Domain\Catalogo;
use InvalidArgumentException;

/**
 * Diagnóstico local de una idea o proyecto:
 * combina los libros indexados, el catálogo y reglas heurísticas.
 * No genera texto con un LLM; devuelve evidencia citada y una lista de revisión.
 */
final class Diagnostico
{
    private const ACABADOS = [
        'barniz-agua' => 'Barniz al agua',
        'barniz-solvente' => 'Barniz solvente',
        'laca' => 'Laca',
        'aceite' => 'Aceite',
        'sin-acabado' => 'Sin acabado',
        'no-se' => 'Todavía no lo sé',
    ];

    /** @return array<string,string> */
    public static function acabados(): array
    {
        return self::ACABADOS;
    }

    private const CATEGORIAS = [
        'estructura' => [
            'titulo' => 'Estructura y ensambles',
            'consulta' => 'ensamble',
            'recomendacion' => 'Define el sistema de unión antes de cortar: minifix/tarugo para tablero, espiga o cola de milano para madera sólida. Comprueba escuadra y que el claro no flexione.',
        ],
        'materiales' => [
            'titulo' => 'Materiales y humedad',
            'consulta' => 'humedad madera',
            'recomendacion' => 'Elige el tablero por uso y humedad, no solo por precio. Revisa espesor, clase de emisión, canto y estabilidad; deja holgura para el movimiento de la madera.',
        ],
        'cortes' => [
            'titulo' => 'Cortes y despiece',
            'consulta' => 'corte sierra',
            'recomendacion' => 'Suma kerf y orilla al despiece, respeta la veta y corta primero las piezas grandes. Marca la cara vista y conserva una referencia común.',
        ],
        'acabados' => [
            'titulo' => 'Acabados',
            'consulta' => 'barniz',
            'recomendacion' => 'Lija 120 y 220, limpia el polvo y aplica capas finas. En interiores prefiere bajo olor y buena ventilación; sella los cantos, que es por donde entra la humedad.',
        ],
        'herramientas' => [
            'titulo' => 'Herramientas y técnica',
            'consulta' => 'herramienta',
            'recomendacion' => 'Comprueba que tienes la broca exacta para cada herraje y una guía recta. Una prensa y un tope bien puestos valen más que improvisar con la mano cerca de la sierra.',
        ],
        'instalacion' => [
            'titulo' => 'Instalación y anclaje',
            'consulta' => 'anclaje',
            'recomendacion' => 'Verifica el tipo de muro antes de taladrar y deja holguras. Si el mueble es alto o estrecho, ancla la parte superior; no lo dejes solo apoyado.',
        ],
        'seguridad' => [
            'titulo' => 'Seguridad',
            'consulta' => 'seguridad',
            'recomendacion' => 'Usa lentes, respirador para polvo, protección auditiva y empujadores. Ventila el acabado y no ancles un mueble alto solo con taquetes de plástico.',
        ],
        'medidas' => [
            'titulo' => 'Medidas y ergonomía',
            'consulta' => 'medidas',
            'recomendacion' => 'Mide el hueco en tres puntos y descuenta holguras y zócalo. Confirma que el mueble pase por puertas y escaleras antes de comprar material.',
        ],
    ];

    /**
     * @param array<string,mixed> $entrada
     * @return array<string,mixed>
     */
    public static function evaluar(int $usuarioId, array $entrada): array
    {
        $idea = trim((string) ($entrada['idea'] ?? ''));
        if (mb_strlen($idea) < 10) {
            throw new InvalidArgumentException('Describe la idea con al menos 10 caracteres.');
        }
        if (mb_strlen($idea) > 2000) {
            throw new InvalidArgumentException('La descripción es demasiado larga (máximo 2000 caracteres).');
        }

        $tipo = (string) ($entrada['tipo'] ?? 'otro');
        if (!in_array($tipo, ['closet', 'librero', 'escritorio', 'otro'], true)) {
            $tipo = 'otro';
        }
        $tipoNombre = match ($tipo) {
            'closet' => 'Clóset',
            'librero' => 'Librero',
            'escritorio' => 'Escritorio',
            default => 'Proyecto a medida',
        };

        $ancho = self::medida($entrada['ancho_mm'] ?? null);
        $alto = self::medida($entrada['alto_mm'] ?? null);
        $fondo = self::medida($entrada['fondo_mm'] ?? null);
        $medidas = $ancho !== null && $alto !== null && $fondo !== null
            ? "{$ancho} × {$alto} × {$fondo} mm"
            : 'sin medidas completas';

        $materialSku = trim((string) ($entrada['material'] ?? ''));
        $materiales = Catalogo::materiales();
        $material = $materialSku !== '' && isset($materiales[$materialSku]) ? $materiales[$materialSku] : null;
        $materialNombre = $material !== null ? (string) $material['nombre'] : 'sin definir';

        $acabado = trim((string) ($entrada['acabado'] ?? ''));
        if ($acabado !== '' && !isset(self::ACABADOS[$acabado])) {
            $acabado = '';
        }
        $acabadoNombre = $acabado !== '' ? self::ACABADOS[$acabado] : 'sin definir';

        $infantil = (bool) ($entrada['infantil'] ?? false)
            || preg_match('/ni[nñ]o|infantil|beb[eé]/iu', $idea) === 1;
        $humedad = preg_match('/ba[nñ]o|cocina|exterior|jard[ií]n|humedad|intemperie/iu', $idea) === 1;

        $general = Asistente::evidencias($usuarioId, $idea, 4);
        $categorias = [];
        $fuentes = [];
        $todas = [];
        $usadas = [];
        foreach (self::CATEGORIAS as $clave => $definicion) {
            $evidencias = Asistente::evidenciasDiversas($usuarioId, $definicion['consulta'], 2);
            if ($evidencias === [] && $general !== []) {
                $evidencias = array_slice($general, 0, 2);
            }
            $recortadas = [];
            foreach ($evidencias as $evidencia) {
                $usadas[(string) $evidencia['documento']] = true;
                $recortadas[] = [
                    'id' => (int) $evidencia['id'],
                    'documento' => (string) $evidencia['documento'],
                    'pagina' => $evidencia['pagina'] !== null ? (int) $evidencia['pagina'] : null,
                    'texto' => mb_substr((string) $evidencia['texto'], 0, 380),
                ];
                $todas[] = $evidencia;
                $claveFuente = (string) $evidencia['documento'] . '|' . (string) ($evidencia['pagina'] ?? '');
                $fuentes[$claveFuente] = [
                    'documento' => (string) $evidencia['documento'],
                    'pagina' => $evidencia['pagina'] !== null ? (int) $evidencia['pagina'] : null,
                ];
            }
            $categorias[] = [
                'clave' => $clave,
                'titulo' => $definicion['titulo'],
                'recomendacion' => $definicion['recomendacion'],
                'evidencias' => $recortadas,
            ];
        }

        $riesgos = [];
        if ($ancho === null || $alto === null || $fondo === null) {
            $riesgos[] = [
                'titulo' => 'Faltan medidas del espacio',
                'detalle' => 'Sin ancho, alto y fondo no se puede verificar el ajuste ni calcular el material. Mide el hueco en tres puntos y anota puertas, zócalos y obstáculos.',
            ];
        }
        if (($alto !== null && $alto >= 1200) || $tipo === 'librero') {
            $riesgos[] = [
                'titulo' => 'Riesgo de volcado',
                'detalle' => 'Un mueble alto o estrecho debe anclarse a un muro firme con dos escuadras y fijación adecuada. No lo dejes solo apoyado ni cargues el entrepaño superior.',
            ];
        }
        if ($tipo === 'closet' && $fondo !== null && $fondo > 0 && $fondo < 550) {
            $riesgos[] = [
                'titulo' => 'Fondo insuficiente para percha',
                'detalle' => 'Con menos de 550 mm la ropa en percha queda apretada. Considera 600 mm o cambia a módulos de ropa doblada.',
            ];
        }
        if ($ancho !== null && $ancho > 1000) {
            $riesgos[] = [
                'titulo' => 'Claros largos',
                'detalle' => 'Un claro mayor a 1000 mm puede flexionar. Divide en módulos o refuerza el entrepaño con un travesaño o canto rígido.',
            ];
        }
        if ($material !== null && in_array((string) ($material['categoria'] ?? ''), ['tablero_fibra', 'tablero_particulas'], true)) {
            $riesgos[] = [
                'titulo' => 'MDF/aglomerado y humedad',
                'detalle' => 'Estos tableros se hinchan con la humedad y pueden emitir formaldehído. Sella cantos y caras; para baño/cocina usa triplay marino o tablero con protección. Revisa la clase de emisión del proveedor.',
            ];
        }
        if ($infantil) {
            $riesgos[] = [
                'titulo' => 'Mueble infantil',
                'detalle' => 'Evita pinturas con plomo y acabados no aptos para niños. Ventila, sella cantos y revisa emisiones de formaldehído. No afirmes cumplimiento normativo sin certificado.',
            ];
        }
        if ($acabado === '' || $acabado === 'sin-acabado') {
            $riesgos[] = [
                'titulo' => 'Acabado sin definir',
                'detalle' => 'Un mueble sin acabado se ensucia y absorbe humedad. Define barniz, laca o aceite según uso y ventilación; sella cantos.',
            ];
        }
        if ($humedad) {
            $riesgos[] = [
                'titulo' => 'Ambiente húmedo',
                'detalle' => 'Para baño, cocina o exterior evita MDF/aglomerado sin protección. Usa triplay marino, madera tratada o sellado completo; revisa herrajes inoxidables.',
            ];
        }

        $preguntas = [];
        if ($ancho === null || $alto === null || $fondo === null) {
            $preguntas[] = '¿Cuáles son el ancho, alto y fondo exactos del espacio?';
        }
        if ($material === null) {
            $preguntas[] = '¿Qué material tienes o puedes conseguir (MDF, aglomerado, triplay, madera sólida)?';
        }
        if ($acabado === '') {
            $preguntas[] = '¿Qué acabado buscas: barniz, laca, aceite o sin acabado?';
        }
        $preguntas[] = '¿El mueble va fijo a la pared o debe poder moverse?';
        $preguntas[] = '¿Quién lo va a usar y qué peso debe soportar?';
        $preguntas[] = '¿Cuál es el presupuesto de material y mano de obra?';

        $checklist = [
            'Medir ancho, alto y fondo en tres puntos; descontar zócalo y holguras.',
            'Confirmar que el mueble termine pase por puertas y escaleras.',
            'Verificar el tipo de muro antes de elegir el anclaje.',
            'Definir unión por pieza (minifix, tarugo, tornillo, espiga).',
            'Sumar kerf y orilla al despiece; revisar veta y cantos.',
            'Comprobar humedad, clase de emisión y espesor del tablero.',
            'Lijar, sellar cantos y elegir acabado apto para el uso.',
            'Probar herrajes y holguras antes del acabado final.',
            'Anclar el mueble alto y revisar estabilidad con carga.',
            'Cotizar con merma, mano de obra, instalación e IVA; no afirmar cumplimiento de normas sin evidencia.',
        ];

        $resumen = 'Diagnóstico local de ' . mb_strtolower($tipoNombre) . ' · ' . $medidas
            . ' · material: ' . $materialNombre . ' · acabado: ' . $acabadoNombre
            . ' · ' . count($riesgos) . ' alertas.';
        $inicio = hrtime(true);

        $fragmentos = [];
        foreach (array_slice($todas, 0, 6) as $evidencia) {
            $fragmentos[] = [
                'id' => (int) $evidencia['id'],
                'texto' => mb_substr((string) $evidencia['texto'], 0, 500),
                'documento' => (string) $evidencia['documento'],
                'pagina' => $evidencia['pagina'] !== null ? (int) $evidencia['pagina'] : null,
            ];
        }
        $contexto = json_encode([
            'pregunta' => $idea,
            'perfil' => ['tipo' => $tipo, 'ancho_mm' => $ancho, 'alto_mm' => $alto, 'fondo_mm' => $fondo, 'material' => $materialNombre, 'acabado' => $acabadoNombre, 'infantil' => $infantil],
            'fragmentos' => $fragmentos,
        ], JSON_UNESCAPED_UNICODE);

        $pdo = Database::pdo();
        $pdo->prepare(
            'INSERT INTO eventos_ia (usuario_id, tipo, contexto_json, propuesta, modelo, latencia_ms)
             VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([
            $usuarioId,
            'consulta',
            $contexto,
            $resumen,
            'diagnostico-local',
            (int) round((hrtime(true) - $inicio) / 1e6),
        ]);
        $eventoId = Database::ultimoId($pdo);

        return [
            'evento_id' => $eventoId,
            'entendido' => [
                'idea' => mb_substr($idea, 0, 240),
                'tipo' => $tipoNombre,
                'medidas' => $medidas,
                'material' => $materialNombre,
                'acabado' => $acabadoNombre,
                'infantil' => $infantil,
            ],
            'preguntas' => $preguntas,
            'riesgos' => $riesgos,
            'categorias' => $categorias,
            'general' => array_map(static fn (array $e): array => [
                'documento' => (string) $e['documento'],
                'pagina' => $e['pagina'] !== null ? (int) $e['pagina'] : null,
                'texto' => mb_substr((string) $e['texto'], 0, 600),
            ], $general),
            'checklist' => $checklist,
            'fuentes' => array_values($fuentes),
            'resumen' => $resumen,
        ];
    }

    private static function medida(mixed $valor): ?int
    {
        if (!is_numeric($valor)) {
            return null;
        }
        $numero = (int) round((float) $valor);
        return $numero > 0 && $numero <= 20000 ? $numero : null;
    }
}
