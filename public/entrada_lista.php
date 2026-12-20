<?php
session_start();require __DIR__.'/../src/StudentAccess.php';header('Cache-Control: no-store');
?><!doctype html><html lang="es"><meta charset="utf-8"><title>Entrando al barrio</title><p>¡Cuenta lista! Entrando al barrio… <a href="world.php" target="_top">Continuar</a></p><script>window.top.location.replace('world.php');</script></html>
