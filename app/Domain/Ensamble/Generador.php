<?php

declare(strict_types=1);

namespace App\Domain\Ensamble;

/**
 * Secuencia de ensamble para el taller: orden, herramienta, fijación,
 * tiempo y seguridad. Se deriva de la especificación y del despiece.
 */
final class Generador
{
    /**
     * @param array<string,mixed> $spec
     * @param list<array<string,mixed>> $paneles
     * @return array{pasos:list<array<string,mixed>>,minutos:int}
     */
    public static function generar(array $spec, array $paneles): array
    {
        if (($spec['tipo'] ?? 'closet') === 'escritorio') {
            return self::escritorio($spec, $paneles);
        }
        if (($spec['tipo'] ?? 'closet') === 'plantilla') {
            return self::plantilla($spec);
        }
        if (($spec['tipo'] ?? 'closet') === 'plano') {
            return self::plano($spec);
        }

        $par = $spec['parametros'];
        $puertas = (int) $par['puertas'];
        $cajones = (int) $par['cajones'];
        $entrepanos = (int) $par['entrepanos'];
        $modulos = (int) $par['modulos'];
        $alto = (int) $spec['espacio']['alto_mm'];

        $pasos = [];
        $sumar = static function (
            string $titulo,
            string $descripcion,
            string $herramienta,
            string $fijacion,
            int $minutos,
            array $piezas,
            array $seguridad
        ) use (&$pasos): void {
            $pasos[] = [
                'orden' => count($pasos) + 1,
                'titulo' => $titulo,
                'descripcion' => $descripcion,
                'herramienta' => $herramienta,
                'fijacion' => $fijacion,
                'minutos' => $minutos,
                'piezas' => $piezas,
                'seguridad' => $seguridad,
            ];
        };

        $sumar(
            'Preparar el área y revisar el despiece',
            'Extiende las piezas, verifica medidas contra la lista de cortes y separa por módulo. Revisa que el tablero no tenga golpes en las caras vistas.',
            'Banco de trabajo, escuadra, lápiz',
            '—',
            10,
            ['Todas'],
            ['Lentes de seguridad', 'Extracción de polvo', 'Piso libre de recortes']
        );

        $sumar(
            'Marcar y perforar',
            'Marca los barrenos de minifix a 37 mm del borde y los de bisagra a 100 mm de los extremos. Perfora antes de armar.',
            'Taladro, broca 5 mm y 15 mm, escuadra',
            'Minifix 15 mm y tarugos 8×30',
            15,
            ['costados', 'base', 'techo', 'divisores', 'puertas'],
            ['Lentes', 'Respirador si lijas', 'Sujeta la pieza con prensa']
        );

        $sumar(
            'Armar el cuerpo',
            'Une base y techo a los dos costados. Aprieta sin forzar: si el barreno no alinea, revisa la marca antes de insistir.',
            'Desarmador, llave hexagonal, mazo de goma',
            'Minifix + tarugo',
            20,
            ['costado_izquierdo', 'costado_derecho', 'base', 'techo', 'zocalo'],
            ['Guantes al manejar cantos', 'No metas la mano entre piezas']
        );

        if ($modulos > 1) {
            $sumar(
                'Colocar divisores',
                'Presenta cada divisor a escuadra y fíjalo a base y techo. Verifica que quede a plomo antes de apretar.',
                'Escuadra, desarmador',
                'Minifix + tarugo',
                8 * max(1, $modulos - 1),
                ['divisores'],
                ['Dos personas si el mueble es alto']
            );
        }

        $sumar(
            'Fijar el fondo',
            'Clava o engrapa el fondo al reverso, empezando por una esquina y siguiendo el perímetro. Es lo que evita que el mueble se cuadre.',
            'Engrapadora o martillo, clavos de 1"',
            'Grapa o clavo',
            15,
            ['fondo'],
            ['Lentes', 'Cuidado con clavos que atraviesan']
        );

        if ($entrepanos > 0) {
            $sumar(
                'Instalar entrepaños',
                'Coloca los soportes a la altura marcada y verifica el claro libre antes de cargar. Un entrepaño largo necesita travesaño.',
                'Taladro, broca 5 mm, martillo',
                'Soportes de 5 mm',
                5 + 2 * ($modulos * $entrepanos),
                ['entrepanos'],
                ['No cargues hasta verificar el apoyo']
            );
        }

        if ($cajones > 0) {
            $sumar(
                'Armar cajones e instalar correderas',
                'Arma la caja, fija el fondo y monta la corredera a la misma altura en ambos lados. Prueba el cajón antes de cerrar el mueble.',
                'Taladro, desarmador, escuadra',
                'Tornillos 4×50 + correderas',
                20 * $cajones,
                ['cajon_frente', 'cajon_laterales', 'cajon_fondo'],
                ['Guantes', 'Verifica que el cajón no roce']
            );
        }

        if ($puertas > 0) {
            $sumar(
                'Colgar puertas y ajustar bisagras',
                'Monta las bisagras en la puerta, presenta la puerta y ajusta en los tres ejes hasta que el canto quede parejo.',
                'Desarmador, bisagras de 35 mm',
                'Bisagras + tornillos',
                10 * $puertas,
                ['puertas'],
                ['Dos personas para puertas grandes', 'No fuerces la bisagra']
            );
        }

        if ($alto > 1200) {
            $sumar(
                'Anclar a muro',
                'Con el mueble en su lugar, fija la parte superior a la pared con dos escuadras. Este paso no es opcional en muebles altos.',
                'Taladro, taquetes, escuadras',
                '2 anclajes a muro',
                10,
                ['costado_izquierdo', 'costado_derecho'],
                ['Verifica el tipo de pared', 'No taladres instalaciones ocultas']
            );
        }

        $sumar(
            'Acabado y limpieza',
            'Lija suave en cantos vistos, retira polvo y aplica el acabado elegido en área ventilada. Deja secar antes de usar.',
            'Lija 220, paño, brocha o pistola',
            'Barniz o laca',
            20,
            ['Todas'],
            ['Respirador y guantes', 'Ventilación', 'Sin flama cerca']
        );

        $minutos = 0;
        foreach ($pasos as $paso) {
            $minutos += (int) $paso['minutos'];
        }

        return ['pasos' => $pasos, 'minutos' => $minutos];
    }

    /**
     * @param array<string,mixed> $spec
     * @param list<array<string,mixed>> $paneles
     * @return array{pasos:list<array<string,mixed>>,minutos:int}
     */
    private static function escritorio(array $spec, array $paneles): array
    {
        $cajones = (int) $spec['parametros']['cajones'];
        $pasos = [];
        $sumar = static function (
            string $titulo,
            string $descripcion,
            string $herramienta,
            string $fijacion,
            int $minutos,
            array $piezas,
            array $seguridad
        ) use (&$pasos): void {
            $pasos[] = [
                'orden' => count($pasos) + 1,
                'titulo' => $titulo,
                'descripcion' => $descripcion,
                'herramienta' => $herramienta,
                'fijacion' => $fijacion,
                'minutos' => $minutos,
                'piezas' => $piezas,
                'seguridad' => $seguridad,
            ];
        };

        $sumar(
            'Preparar piezas y revisar el despiece',
            'Verifica la tapa, los dos costados y el travesaño. Marca los barrenos antes de armar.',
            'Banco, escuadra, lápiz',
            '—',
            10,
            ['tablero', 'costados', 'travesaño_trasero'],
            ['Lentes', 'Extractor de polvo']
        );
        $sumar(
            'Unir costados a la tapa',
            'Fija cada costado por debajo de la tapa, a escuadra. Refuerza con tornillos desde dentro.',
            'Taladro, broca 4 mm, desarmador',
            'Tornillos 4×50 + tarugos',
            20,
            ['tablero', 'costados'],
            ['Sujeta con prensa', 'No atornilles sobre el canto sin pretaladro']
        );
        $sumar(
            'Fijar travesaño trasero',
            'Coloca el travesaño entre costados, pegado al fondo. Es lo que evita que el escritorio se cuadre.',
            'Taladro, desarmador',
            'Tornillos 4×50',
            10,
            ['travesaño_trasero'],
            ['Verifica escuadra antes de apretar']
        );
        if ($cajones > 0) {
            $sumar(
                'Armar cajón e instalar correderas',
                'Arma la caja, fija el fondo y monta la corredera a la misma altura en ambos lados. Prueba antes de cerrar.',
                'Taladro, desarmador, escuadra',
                'Tornillos + correderas',
                25 * $cajones,
                ['cajon_frente', 'cajon_laterales', 'cajon_fondo'],
                ['Guantes', 'Comprueba que no roce']
            );
        }
        $sumar(
            'Acabado y limpieza',
            'Lija cantos vistos, retira polvo y aplica el acabado en área ventilada.',
            'Lija 220, paño, brocha',
            'Barniz o laca',
            20,
            ['Todas'],
            ['Respirador y guantes', 'Ventilación']
        );

        $minutos = 0;
        foreach ($pasos as $paso) {
            $minutos += (int) $paso['minutos'];
        }

        return ['pasos' => $pasos, 'minutos' => $minutos];
    }

    /**
     * Secuencia de una plantilla Arquinube.
     * @param array<string,mixed> $spec
     * @return array{pasos:list<array<string,mixed>>,minutos:int}
     */
    private static function plantilla(array $spec): array
    {
        $definicion = \App\Domain\Plantillas\Catalogo::definicion((string) ($spec['plantilla_clave'] ?? ''));
        $pasos = [];
        $minutos = 0;
        foreach (($definicion['pasos'] ?? []) as $indice => $paso) {
            $duracion = max(1, (int) ($paso['minutos'] ?? 15));
            $minutos += $duracion;
            $pasos[] = [
                'orden' => $indice + 1,
                'titulo' => (string) $paso['titulo'],
                'descripcion' => (string) $paso['descripcion'],
                'herramienta' => 'Herramientas del manual; revisa la guía general',
                'fijacion' => 'Según el manual de la plantilla',
                'minutos' => $duracion,
                'piezas' => ['Todas'],
                'seguridad' => ['Lentes', 'Respirador para polvo', 'Ventilación al acabar'],
            ];
        }
        if ($pasos === []) {
            $pasos[] = [
                'orden' => 1,
                'titulo' => 'Preparar y armar',
                'descripcion' => 'Corta las piezas y sigue el manual de la plantilla.',
                'herramienta' => 'Banco, escuadra, taladro',
                'fijacion' => 'Según el manual',
                'minutos' => 30,
                'piezas' => ['Todas'],
                'seguridad' => ['Lentes', 'Respirador'],
            ];
            $minutos = 30;
        }
        return ['pasos' => $pasos, 'minutos' => $minutos];
    }


    /**
     * @param array<string,mixed> $spec
     * @return array{pasos:list<array<string,mixed>>,minutos:int}
     */
    private static function plano(array $spec): array
    {
        $pasos = [];
        $minutos = 0;
        foreach (($spec['plan_pasos'] ?? []) as $indice => $paso) {
            $duracion = max(1, (int) ($paso['minutos'] ?? 15));
            $minutos += $duracion;
            $pasos[] = [
                'orden' => $indice + 1,
                'titulo' => (string) ($paso['titulo'] ?? 'Paso'),
                'descripcion' => (string) ($paso['descripcion'] ?? ''),
                'herramienta' => 'Herramientas del plano',
                'fijacion' => 'Según el plano',
                'minutos' => $duracion,
                'piezas' => ['Todas'],
                'seguridad' => ['Lentes', 'Respirador para polvo', 'Ventilación al acabar'],
            ];
        }
        if ($pasos === []) {
            $pasos[] = ['orden' => 1, 'titulo' => 'Preparar y armar', 'descripcion' => 'Corta las piezas y sigue el plano.', 'herramienta' => 'Banco', 'fijacion' => 'Según el plano', 'minutos' => 30, 'piezas' => ['Todas'], 'seguridad' => ['Lentes']];
            $minutos = 30;
        }
        return ['pasos' => $pasos, 'minutos' => $minutos];
    }

}
