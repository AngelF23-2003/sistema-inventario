<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Cookie;
use App\Core\Request;
use App\Core\Session;

/**
 * Preferencias del usuario guardadas en cookies y panel de gestión de
 * cookies (RF-07): establecer, leer, caducar y eliminar.
 */
final class PreferenciasController extends Controller
{
    public const TEMAS = ['light' => 'Claro', 'dark' => 'Oscuro'];
    public const POR_PAGINA = [10, 25, 50, 100];
    private const UN_ANIO = 365 * 24 * 60;

    /** Descripción de las cookies que usa el sistema. */
    private const DESCRIPCIONES = [
        'tema' => 'Tema de la interfaz (claro u oscuro).',
        'por_pagina' => 'Registros por página en los listados.',
        Auth::COOKIE_RECORDAR => 'Mantiene la sesión abierta ("Recordarme").',
    ];

    public function index(): void
    {
        $this->view('preferencias/index', [
            'title' => 'Preferencias y cookies',
            'temaActual' => self::tema(),
            'porPaginaActual' => self::porPagina(),
            'scripts' => ['preferencias.js'],
        ]);
    }

    public function guardar(): void
    {
        $tema = Request::string('tema');
        $porPagina = (int) Request::input('por_pagina', 0);

        if (!array_key_exists($tema, self::TEMAS) || !in_array($porPagina, self::POR_PAGINA, true)) {
            $this->backWithError('Selecciona valores válidos.');
        }

        Cookie::set('tema', $tema, self::UN_ANIO);
        Cookie::set('por_pagina', (string) $porPagina, self::UN_ANIO);

        Session::flash('success', 'Preferencias guardadas en cookies.');
        $this->redirect('/preferencias');
    }

    /** Leer: lista las cookies del sistema. */
    public function listar(): void
    {
        $cookies = [[
            'nombre' => session_name(),
            'valor' => '(identificador de sesión)',
            'descripcion' => 'Sesión de PHP. Se borra al cerrar el navegador.',
            'protegida' => true,
        ]];

        foreach (Cookie::all() as $nombre => $valor) {
            $cookies[] = [
                'nombre' => $nombre,
                // El token de "Recordarme" es secreto: solo se muestra el inicio.
                'valor' => $nombre === Auth::COOKIE_RECORDAR ? substr($valor, 0, 8) . '…' : $valor,
                'descripcion' => self::DESCRIPCIONES[$nombre] ?? 'Cookie creada desde este panel.',
                'protegida' => false,
            ];
        }

        $this->json(['cookies' => $cookies]);
    }

    /** Establecer: crea una cookie con el nombre, valor y duración indicados. */
    public function crear(): void
    {
        $nombre = Request::string('nombre');
        $valor = Request::string('valor');
        $minutos = (int) Request::input('minutos', 0);

        if (!self::nombreValido($nombre) || $nombre === Auth::COOKIE_RECORDAR) {
            $this->json(['error' => 'Usa solo minúsculas, números y guion bajo (máximo 30 caracteres).'], 422);
        }
        if (mb_strlen($valor) > 200 || $minutos < 0 || $minutos > self::UN_ANIO) {
            $this->json(['error' => 'El valor o la duración no son válidos.'], 422);
        }

        Cookie::set($nombre, $valor, $minutos);
        $this->json(['mensaje' => "Cookie «{$nombre}» establecida."], 201);
    }

    /** Caducar: cambia la fecha de vencimiento de una cookie existente. */
    public function caducar(string $nombre): void
    {
        $minutos = (int) Request::input('minutos', 1);
        if (!self::nombreValido($nombre) || !Cookie::has($nombre)) {
            $this->json(['error' => 'La cookie no existe.'], 404);
        }
        if ($minutos < 1 || $minutos > self::UN_ANIO) {
            $this->json(['error' => 'Indica entre 1 minuto y 1 año.'], 422);
        }

        Cookie::expire($nombre, $minutos);
        $this->json(['mensaje' => "La cookie «{$nombre}» caducará en {$minutos} minuto(s)."]);
    }

    /** Eliminar: borra la cookie de inmediato. */
    public function eliminar(string $nombre): void
    {
        if (!self::nombreValido($nombre) || !Cookie::has($nombre)) {
            $this->json(['error' => 'La cookie no existe.'], 404);
        }

        if ($nombre === Auth::COOKIE_RECORDAR) {
            Auth::olvidarDispositivo(); // también invalida el token en la base de datos
        } else {
            Cookie::delete($nombre);
        }
        $this->json(['mensaje' => "Cookie «{$nombre}» eliminada."]);
    }

    public static function tema(): string
    {
        $tema = Cookie::get('tema', 'light');
        return array_key_exists($tema, self::TEMAS) ? $tema : 'light';
    }

    public static function porPagina(): int
    {
        $valor = (int) Cookie::get('por_pagina', '10');
        return in_array($valor, self::POR_PAGINA, true) ? $valor : 10;
    }

    private static function nombreValido(string $nombre): bool
    {
        return (bool) preg_match('/^[a-z0-9_]{1,30}$/', $nombre);
    }
}
