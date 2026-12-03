<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
class AccesoModulo {
 public function handle(Request $request, Closure $next, string $modulo): Response {
  abort_unless(auth()->check() && $request->user()->accede($modulo) && (int) $request->user()->Estatus === 1, 403);
  return $next($request);
 }
}
