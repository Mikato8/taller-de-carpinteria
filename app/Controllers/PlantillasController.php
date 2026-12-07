<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Domain\Catalogo;
use App\Domain\Conocimiento\Conocimiento;
use App\Domain\Plantillas\Catalogo as Plantillas;
use App\Repositories\PlanRepository;

final class PlantillasController
{
    public static function index(): never
    {
        $todas = Plantillas::listar();
        $q = trim((string) ($_GET['q'] ?? ''));
        $categoria = trim((string) ($_GET['categoria'] ?? ''));
        $dificultad = trim((string) ($_GET['dificultad'] ?? ''));

        $plantillas = array_filter($todas, static function (array $p) use ($q, $categoria, $dificultad): bool {
            if ($categoria !== '' && ($p['categoria'] ?? '') !== $categoria) {
                return false;
            }
            if ($dificultad !== '' && ($p['dificultad'] ?? '') !== $dificultad) {
                return false;
            }
            if ($q === '') {
                return true;
            }
            $texto = ($p['nombre'] ?? '') . ' ' . ($p['descripcion'] ?? '') . ' ' . ($p['fuente'] ?? '') . ' ' . ($p['categoria'] ?? '');
            return mb_stripos($texto, $q) !== false;
        });

        $categorias = [];
        $dificultades = [];
        foreach ($todas as $p) {
            $categorias[(string) ($p['categoria'] ?? 'Otros')] = true;
            $dificultades[(string) ($p['dificultad'] ?? 'Sin nivel')] = true;
        }
        ksort($categorias);
        $orden = ['Principiante' => 1, 'Intermedio' => 2, 'Avanzado' => 3, 'Sin nivel' => 4];
        uksort($dificultades, static fn (string $a, string $b): int => ($orden[$a] ?? 9) <=> ($orden[$b] ?? 9));

        $planesPublicos = PlanRepository::publicos(6);
        $usuario = Auth::usuario();
        require BASE_PATH . '/views/plantillas.php';
        exit;
    }

    public static function editor(): never
    {
        $clave = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($_GET['clave'] ?? ''))) ?? '';
        $definicion = Plantillas::definicion($clave);
        if ($definicion === null) {
            http_response_code(404);
            require BASE_PATH . '/views/404.php';
            exit;
        }

        $usuario = Auth::usuario();
        $materiales = Catalogo::materiales();
        $referencias = Conocimiento::buscar($definicion['nombre'] . ' ' . ($definicion['categoria'] ?? ''), 3);
        $acabados = [
            'barniz-agua' => 'Barniz al agua',
            'barniz-solvente' => 'Barniz solvente',
            'laca' => 'Laca',
            'aceite' => 'Aceite',
            'sin-acabado' => 'Sin acabado',
        ];
        require BASE_PATH . '/views/plantilla.php';
        exit;
    }
}
