<?php

declare(strict_types=1);

namespace App\Domain\Planos;

use InvalidArgumentException;

/**
 * Evaluador de fórmulas seguro (sin eval): números, variables, + - * /,
 * paréntesis y funciones min, max, round, ceil, floor, abs.
 */
final class Formula
{
    /** @var list<string> */
    private array $tokens = [];
    private int $pos = 0;

    /** @var array<string,float> */
    private array $variables;

    /** @param array<string,float|int> $variables */
    private function __construct(array $variables)
    {
        $this->variables = array_map(static fn ($v): float => (float) $v, $variables);
    }

    /** @param array<string,float|int> $variables */
    public static function evaluar(string $expresion, array $variables = []): float
    {
        $expresion = trim($expresion);
        if ($expresion === '' || mb_strlen($expresion) > 500) {
            throw new InvalidArgumentException('La fórmula está vacía o es demasiado larga.');
        }
        $calculadora = new self(array_merge(['PI' => M_PI], $variables));
        $calculadora->tokens = $calculadora->tokenizar($expresion);
        $calculadora->pos = 0;
        $valor = $calculadora->expr();
        if ($calculadora->pos !== count($calculadora->tokens)) {
            throw new InvalidArgumentException('La fórmula tiene un símbolo inesperado.');
        }
        if (!is_finite($valor)) {
            throw new InvalidArgumentException('La fórmula no da un número válido.');
        }
        return $valor;
    }

    /** @return list<string> */
    private function tokenizar(string $expresion): array
    {
        $patron = '/\s*([A-Za-z_][A-Za-z0-9_]*|\d+(?:\.\d+)?|[()+\-*\/,])/u';
        if (preg_match_all($patron, $expresion, $coincidencias) === false) {
            throw new InvalidArgumentException('No se pudo leer la fórmula.');
        }
        $tokens = $coincidencias[1] ?? [];
        $unidos = implode('', $tokens);
        $limpia = preg_replace('/\s+/', '', $expresion) ?? '';
        if ($unidos !== $limpia) {
            throw new InvalidArgumentException('La fórmula contiene caracteres no permitidos.');
        }
        return $tokens;
    }

    private function expr(): float
    {
        $valor = $this->term();
        while ($this->actual() === '+' || $this->actual() === '-') {
            $operador = $this->actual();
            $this->pos++;
            $derecha = $this->term();
            $valor = $operador === '+' ? $valor + $derecha : $valor - $derecha;
        }
        return $valor;
    }

    private function term(): float
    {
        $valor = $this->factor();
        while ($this->actual() === '*' || $this->actual() === '/') {
            $operador = $this->actual();
            $this->pos++;
            $derecha = $this->factor();
            if ($operador === '/' && abs($derecha) < 1e-12) {
                throw new InvalidArgumentException('La fórmula divide entre cero.');
            }
            $valor = $operador === '*' ? $valor * $derecha : $valor / $derecha;
        }
        return $valor;
    }

    private function factor(): float
    {
        $token = $this->actual();
        if ($token === null) {
            throw new InvalidArgumentException('La fórmula está incompleta.');
        }

        if ($token === '+' || $token === '-') {
            $this->pos++;
            return $token === '-' ? -$this->factor() : $this->factor();
        }
        if ($token === '(') {
            $this->pos++;
            $valor = $this->expr();
            if ($this->actual() !== ')') {
                throw new InvalidArgumentException('Falta cerrar un paréntesis.');
            }
            $this->pos++;
            return $valor;
        }
        if (is_numeric($token)) {
            $this->pos++;
            return (float) $token;
        }
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $token) === 1) {
            $this->pos++;
            if ($this->actual() === '(') {
                return $this->funcion($token);
            }
            return $this->variable($token);
        }
        throw new InvalidArgumentException('Símbolo no válido en la fórmula.');
    }

    private function funcion(string $nombre): float
    {
        $this->pos++; // (
        $argumentos = [];
        if ($this->actual() !== ')') {
            $argumentos[] = $this->expr();
            while ($this->actual() === ',') {
                $this->pos++;
                $argumentos[] = $this->expr();
            }
        }
        if ($this->actual() !== ')') {
            throw new InvalidArgumentException('Falta cerrar la función.');
        }
        $this->pos++;

        return match (mb_strtolower($nombre)) {
            'min' => $argumentos === [] ? throw new InvalidArgumentException('min necesita argumentos.') : min($argumentos),
            'max' => $argumentos === [] ? throw new InvalidArgumentException('max necesita argumentos.') : max($argumentos),
            'round' => round($argumentos[0] ?? 0),
            'ceil' => ceil($argumentos[0] ?? 0),
            'floor' => floor($argumentos[0] ?? 0),
            'abs' => abs($argumentos[0] ?? 0),
            default => throw new InvalidArgumentException('Función no permitida: ' . $nombre),
        };
    }

    private function variable(string $nombre): float
    {
        if (!array_key_exists($nombre, $this->variables)) {
            throw new InvalidArgumentException('La variable «' . $nombre . '» no existe.');
        }
        return $this->variables[$nombre];
    }

    private function actual(): ?string
    {
        return $this->tokens[$this->pos] ?? null;
    }
}
