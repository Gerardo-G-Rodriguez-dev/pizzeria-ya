@extends('layouts.comercial')

@section('titulo', 'Pizzería Ya | Las mejores pizzas de San Luis Potosí')

@section('contenido')
    @include('comercial.secciones.portada')
    @include('comercial.secciones.menu')
    @include('comercial.secciones.promociones')
    @include('comercial.secciones.nosotros')
    @include('comercial.secciones.resenas')
    @include('comercial.secciones.ubicacion')
@endsection