<?php

// MENSAJES DE ERROR Y ÉXITO

$ERRORES = [
    "campos"            => "Debes completar todos los campos obligatorios.",
    "imagen_faltante"   => "Debes subir una imagen.",
    "imagen_peso"       => "La imagen supera el tamaño máximo permitido (5MB).",
    "imagen_formato"    => "Formato de imagen no permitido. Usa JPG, PNG o WEBP.",
    "url_invalida"      => "El enlace proporcionado no es válido.",
    "categoria_invalida"=> "La categoría contiene caracteres no permitidos.",
    "genero_invalido"   => "El género contiene caracteres no permitidos.",
    "artista_invalido"  => "El nombre del artista contiene caracteres no permitidos.",
    "director_invalido" => "El nombre del director no es válido.",
    "descripcion_larga" => "La descripción no puede superar los 500 caracteres.",
    "duplicado"         => "Este elemento ya existe en el catálogo.",
    "multi_incompleto"  => "Hay un elemento del registro múltiple sin completar.",
    "multi_duplicado"   => "Hay duplicados dentro del registro múltiple.",
    "no_permisos"       => "No tienes permisos para realizar esta acción.",
    "sql"               => "Error interno del servidor. Intenta más tarde.",
    "archivo"           => "Error al guardar la imagen. Intenta nuevamente."
];

$EXITO = [
    "registrado"        => "Registrado correctamente.",
    "multi"             => "Todos los elementos fueron registrados exitosamente.",
    "editado"           => "Cambios guardados con éxito.",
    "eliminado"         => "Elemento eliminado correctamente."
];


// FUNCIONES


function enviarError($codigo) {
    global $ERRORES;
    header("Location: ../registro.php?error=" . urlencode($ERRORES[$codigo]));
    exit;
}

function enviarExito($codigo) {
    global $EXITO;
    header("Location: ../registro.php?success=" . urlencode($EXITO[$codigo]));
    exit;
}
