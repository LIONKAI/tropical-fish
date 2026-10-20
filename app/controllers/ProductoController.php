<?php

/**
 * ProductoController — Catálogo de productos y categorías
 * (CDU-03, HU-03, HU-07: RF-01, RF-05, RF-07).
 */
class ProductoController extends Controller
{
    public function index(): void
    {
        $this->requiereAuth();
        $q = trim($_GET['q'] ?? '');
        $this->render('productos/index', [
            'titulo'     => 'Inventario de productos',
            'productos'  => (new Producto())->listar($q, Session::esAdmin()),
            'busqueda'   => $q,
            'categorias' => (new Categoria())->listar(),
        ]);
    }

    public function crear(): void
    {
        $this->requiereAdmin();
        $this->render('productos/form', [
            'titulo'     => 'Nuevo producto',
            'p'          => null,
            'categorias' => (new Categoria())->listar(true),
            'proveedores'=> (new Proveedor())->listar(true),
        ]);
    }

    public function guardar(): void
    {
        $this->requiereAdmin();
        $d = $this->validar();
        if (!$d) {
            $this->redirigir('productos/crear');
        }
        $m = new Producto();
        if ($m->existeCodigo($d['codigo'])) {
            Session::flash('error', 'El código de producto ya existe.');
            $this->redirigir('productos/crear');
        }
        try {
            $m->crear($d);
            Session::flash('ok', 'Producto registrado correctamente.');
            $this->redirigir('productos');
        } catch (Throwable $e) {
            Session::flash('error', $this->mensajeError($e));
            $this->redirigir('productos/crear');
        }
    }

    public function editar(string $id): void
    {
        $this->requiereAdmin();
        $p = (new Producto())->obtener((int) $id);
        if (!$p) {
            Session::flash('error', 'El producto no existe.');
            $this->redirigir('productos');
        }
        $this->render('productos/form', [
            'titulo'     => 'Editar producto',
            'p'          => $p,
            'categorias' => (new Categoria())->listar(true),
            'proveedores'=> (new Proveedor())->listar(true),
        ]);
    }

    public function actualizar(string $id): void
    {
        $this->requiereAdmin();
        $id = (int) $id;
        $d = $this->validar();
        if (!$d) {
            $this->redirigir("productos/editar/$id");
        }
        $m = new Producto();
        if ($m->existeCodigo($d['codigo'], $id)) {
            Session::flash('error', 'El código de producto ya existe en otro producto.');
            $this->redirigir("productos/editar/$id");
        }
        try {
            $m->actualizar($id, $d);
            Session::flash('ok', 'Producto actualizado.');
            $this->redirigir('productos');
        } catch (Throwable $e) {
            Session::flash('error', $this->mensajeError($e));
            $this->redirigir("productos/editar/$id");
        }
    }

    public function cambiarEstado(string $id): void
    {
        $this->requiereAdmin();
        $m = new Producto();
        $p = $m->obtener((int) $id);
        if ($p) {
            $m->cambiarEstado((int) $id, !$p['activo']);
            Session::flash('ok', $p['activo'] ? 'Producto desactivado.' : 'Producto activado.');
        }
        $this->redirigir('productos');
    }

    /** Alta rápida de categoría desde el inventario (admin). */
    public function guardarCategoria(): void
    {
        $this->requiereAdmin();
        $nombre = $this->post('nombre', '');
        if ($nombre === '') {
            Session::flash('error', 'El nombre de la categoría es obligatorio.');
            $this->redirigir('productos');
        }
        try {
            (new Categoria())->crear($nombre, !empty($_POST['maneja_lotes']));
            Session::flash('ok', 'Categoría registrada.');
        } catch (Throwable $e) {
            Session::flash('error', $this->mensajeError($e));
        }
        $this->redirigir('productos');
    }

    public function estadoCategoria(string $id): void
    {
        $this->requiereAdmin();
        (new Categoria())->cambiarEstado((int) $id, ($_POST['activo'] ?? '0') === '1');
        Session::flash('ok', 'Categoría actualizada.');
        $this->redirigir('productos');
    }

    /** Búsqueda JSON para los selectores de ventas, entradas y lotes. */
    public function buscarJson(): void
    {
        $this->requiereAuth();
        $q = trim($_GET['q'] ?? '');
        $tipo = $_GET['tipo'] ?? '';
        $res = (new Producto())->buscar(
            $q,
            soloPeces: $tipo === 'peces',
            sinPeces:  $tipo === 'no-peces'
        );
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($res);
    }

    private function validar(): ?array
    {
        $d = [
            'codigo'            => $this->post('codigo', ''),
            'nombre'            => $this->post('nombre', ''),
            'categoria_id'      => (int) $this->post('categoria_id', 0),
            'proveedor_id'      => (int) $this->post('proveedor_id', 0) ?: null,
            'unidad'            => $this->post('unidad', 'unidad'),
            'precio_compra'     => (float) $this->post('precio_compra', 0),
            'precio_venta'      => (float) $this->post('precio_venta', 0),
            'stock_minimo'      => (int) $this->post('stock_minimo', 0),
            'control_especial'  => $this->post('control_especial'),
            'nota_control'      => $this->post('nota_control'),
            'fecha_vencimiento' => $this->post('fecha_vencimiento'),
        ];
        if ($d['codigo'] === '' || $d['nombre'] === '' || !$d['categoria_id']) {
            Session::flash('error', 'Código, nombre y categoría son obligatorios.');
            return null;
        }
        if ($d['precio_compra'] < 0 || $d['precio_venta'] < 0 || $d['stock_minimo'] < 0) {
            Session::flash('error', 'Los precios y el stock mínimo no pueden ser negativos.');
            return null;
        }
        return $d;
    }
}
