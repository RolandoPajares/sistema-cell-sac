@php
    $lineas = old('items', $lineasIniciales ?? []);
    $lineas = is_array($lineas) && $lineas !== [] ? array_values($lineas) : [[]];
@endphp

<fieldset class="cotizaciones-form-section">
    <legend>2. Productos</legend>
    @error('items')<p class="form-error" role="alert">{{ $message }}</p>@enderror
    <div class="cotizaciones-items" data-quotation-items>
        @foreach ($lineas as $index => $linea)
            @php
                $productoId = data_get($linea, 'producto_id');
                $cantidad = data_get($linea, 'cantidad', 1);
            @endphp
            <div class="cotizaciones-item" data-quotation-item>
                <label>Producto
                    <select name="items[{{ $index }}][producto_id]" required data-product-select>
                        <option value="">Seleccionar producto</option>
                        @foreach ($products as $product)
                            @php($precio = $preciosCotizacion->get($product->id))
                            <option value="{{ $product->id }}" data-price="{{ $precio }}" data-company="{{ $product->empresa_id }}" @selected(is_scalar($productoId) && (string) $productoId === (string) $product->id)>
                                {{ $product->nombre }} · S/ {{ number_format((float) $precio, 2) }}
                            </option>
                        @endforeach
                    </select>
                    @error("items.$index.producto_id")<small class="form-error" data-item-error>{{ $message }}</small>@enderror
                </label>
                <label>Cantidad
                    <input type="number" name="items[{{ $index }}][cantidad]" min="1" max="100000" value="{{ is_scalar($cantidad) ? $cantidad : '' }}" required data-quantity>
                    @error("items.$index.cantidad")<small class="form-error" data-item-error>{{ $message }}</small>@enderror
                </label>
                <output data-line-total>S/ 0.00</output>
                <button type="button" class="cotizaciones-remove-item" data-remove-item @disabled(count($lineas) === 1)>Quitar</button>
            </div>
        @endforeach
    </div>
    <button type="button" class="cotizaciones-add-item" data-add-item>Agregar producto</button>
</fieldset>
