@extends('layouts.tienda.principal')


{{-- seccion Blade que la plantilla principal mostrara en esta vista. --}}
@section('title', 'Contacto | MD Technology Cell')
{{-- seccion Blade que la plantilla principal mostrara en esta vista. --}}
@section('body_class', 'modulo-contacto')

{{-- seccion Blade que la plantilla principal mostrara en esta vista. --}}
@section('content')
    <section class="contacto-banner">
        <div class="container contacto-banner-grid">
            <div>
                <span class="contacto-etiqueta"><i class="bi bi-chat-dots"></i> Estamos para ayudarte</span>
                <h1>Hablemos de tu <span>próximo equipo</span></h1>
                <p>Escríbenos tu consulta o visítanos en nuestra tienda de Bagua. Te ayudamos a elegir el celular o accesorio ideal, con productos originales y atención cercana.</p>
                <div class="contacto-botones"><a class="btn btn-primary" href="#formulario"><i class="bi bi-send"></i> Enviar consulta</a><a class="btn btn-ghost" href="#mapa"><i class="bi bi-geo-alt"></i> Cómo llegar</a></div>
                <ul class="contacto-ventajas"><li><i class="bi bi-patch-check-fill"></i> Productos originales</li><li><i class="bi bi-person-heart"></i> Asesoría personalizada</li><li><i class="bi bi-shop"></i> Atención presencial</li></ul>
            </div>
            <div class="contacto-foto"><img src="{{ asset('assets/cell-legacy/img/publico/nosotros/local.webp') }}" alt="Fachada de la tienda MD Technology Digital Cell"></div>
        </div>
    </section>

    <section class="container contacto-datos">
        <article><i class="bi bi-geo-alt"></i><div><h2>Dirección</h2><p>Jr. Amazonas 563, Bagua</p></div></article>
        <article><i class="bi bi-signpost-2"></i><div><h2>Referencia</h2><p>Cerca de Plásticos Jireh</p></div></article>
        <article><i class="bi bi-calendar-week"></i><div><h2>Horario</h2><p>Lunes a sábado, horario comercial</p></div></article>
        <article><i class="bi bi-envelope-paper"></i><div><h2>Consultas web</h2><p>Déjanos tu mensaje y te respondemos</p></div></article>
    </section>

    <section class="container contacto-seccion" id="formulario">
        <div class="contacto-formulario">
            <div class="contacto-formulario-titulo"><i class="bi bi-chat-square-text"></i><div><h2>Envíanos tu consulta</h2><p>Cuéntanos qué producto buscas o en qué te podemos ayudar.</p></div></div>
{{-- formulario que recopila datos y los envia a la ruta indicada. --}}
            <form method="post" action="{{ route('pages.contact.store') }}">
{{-- proteccion CSRF que valida el origen del formulario. --}}
                @csrf
                <div class="contacto-dos-campos">
                    <div class="form-group">
                        <label for="contact-name">Nombres y apellidos</label>
                        <div class="contacto-campo">
                            <i class="bi bi-person"></i>
                            <input
                                id="contact-name"
                                name="nombre"
                                class="input"
                                value="{{ is_string(old('nombre')) ? old('nombre') : $contactDefaults['nombre'] }}"
                                @error('nombre') aria-invalid="true" aria-describedby="contact-name-error" @enderror
                                required
                                maxlength="120"
                                pattern="{{ \App\Rules\NombreCompleto::PATRON }}"
                                title="{{ \App\Rules\NombreCompleto::MENSAJE }}"
                                autocomplete="name"
                                placeholder="Ej. María Pérez"
                            >
                        </div>
                        @error('nombre') <span id="contact-name-error" class="text-danger">{{ $message }}</span> @enderror
                    </div>

                    <div class="form-group">
                        <label for="contact-email">Correo o celular</label>
                        <div class="contacto-campo">
                            <i class="bi bi-envelope"></i>
                            <input
                                id="contact-email"
                                name="contacto"
                                class="input"
                                value="{{ is_string(old('contacto')) ? old('contacto') : $contactDefaults['contacto'] }}"
                                @error('contacto') aria-invalid="true" aria-describedby="contact-email-error" @enderror
                                required
                                maxlength="160"
                                pattern="(?:[^.\s@]+(?:\.[^.\s@]+)*@[^.\s@]+(?:\.[^.\s@]+)+|{{ \App\Rules\CelularPeruano::PATRON }})"
                                title="Escribe un correo válido o un celular de 9 dígitos que empiece en 9."
                                placeholder="ejemplo@correo.com o 9XX XXX XXX"
                            >
                        </div>
                        @error('contacto') <span id="contact-email-error" class="text-danger">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="form-group">
                    <label for="contact-message">Mensaje</label>
                    <div class="contacto-campo">
                        <i class="bi bi-chat-left-text"></i>
                        <textarea
                            id="contact-message"
                            name="mensaje"
                            rows="5"
                            @error('mensaje') aria-invalid="true" aria-describedby="contact-message-error" @enderror
                            required
                            maxlength="2000"
                            placeholder="Ej.: ¿Tienen disponible el Samsung Galaxy A55 en color azul?"
                        >{{ is_string(old('mensaje')) ? old('mensaje') : '' }}</textarea>
                    </div>
                    @error('mensaje') <span id="contact-message-error" class="text-danger">{{ $message }}</span> @enderror
                </div>

                <div class="contacto-enviar">
                    <small>
                        <i class="bi bi-shield-lock"></i>
                        Tus datos solo se usan para responder tu consulta.
                    </small>
                    <button type="submit" class="btn btn-primary">
                        Enviar consulta
                        <i class="bi bi-send"></i>
                    </button>
                </div>
            </form>
        </div>
        <div class="contacto-mapa" id="mapa">
            <iframe class="contacto-mapa-iframe" src="https://www.google.com/maps?q=Jr.%20Amazonas%20563%2C%20Bagua%2C%20Amazonas%2C%20Per%C3%BA&amp;output=embed" title="Ubicación de MD Technology Digital Cell en Google Maps" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade"></iframe>
            <div class="contacto-mapa-pie"><div><b>MD Technology Digital Cell</b><small>Jr. Amazonas 563, Bagua</small></div><a class="btn btn-primary" href="https://www.google.com/maps/search/?api=1&amp;query=Jr.%20Amazonas%20563%2C%20Bagua%2C%20Amazonas%2C%20Per%C3%BA" target="_blank" rel="noopener noreferrer"><i class="bi bi-sign-turn-right"></i> Ver en Google Maps</a></div>
        </div>
    </section>

    <section class="container contacto-tienda"><span class="contacto-etiqueta"><i class="bi bi-camera"></i> Nuestra tienda</span><h2>Ven y prueba los equipos en persona</h2><p>Exhibimos celulares, audífonos y accesorios de las marcas que más te gustan.</p><div class="contacto-galeria">@for($i = 1; $i <= 4; $i++)<div><img src="{{ asset('assets/cell-legacy/img/publico/inicio/banners/exhibicion'.$i.'.webp') }}" alt="Exhibición de la tienda {{ $i }}"></div>@endfor</div></section>

    <section class="container contacto-final"><div><h2>¿Ya sabes qué equipo quieres?</h2><p>Revisa precios, características y stock disponible en nuestro catálogo antes de visitarnos.</p><a href="{{ route('catalog.index') }}">Ver catálogo <i class="bi bi-arrow-right"></i></a></div><img src="{{ asset('assets/cell-legacy/img/publico/inicio/secciones/hero-devices.webp') }}" alt="Celulares y accesorios"></section>
@endsection
