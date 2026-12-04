#!/usr/bin/env python3
"""Recorta cada lámina Gemini (4 filas) en una imagen por pregunta."""

from __future__ import annotations

from pathlib import Path

from PIL import Image

BASE = Path(__file__).resolve().parent
SALIDA = BASE / "mejoradas"

# (archivo, número de la primera pregunta de la fila superior)
LAMINAS: list[tuple[str, int]] = [
    ("Gemini_Generated_Image_xzp8x0xzp8x0xzp8111.jpg", 1),
    ("Gemini_Generated_Image_f60x8mf60x8mf60x1111.jpg", 5),
]

MARGEN_LATERAL = 0.015  # recorte ligero de bordes blancos laterales


def recortar_en_cuatro(ruta: Path) -> list[Image.Image]:
    imagen = Image.open(ruta).convert("RGB")
    ancho, alto = imagen.size

    izq = int(ancho * MARGEN_LATERAL)
    der = ancho - izq
    imagen = imagen.crop((izq, 0, der, alto))

    ancho, alto = imagen.size
    filas: list[Image.Image] = []
    for indice in range(4):
        superior = int(alto * indice / 4)
        inferior = int(alto * (indice + 1) / 4) if indice < 3 else alto
        filas.append(imagen.crop((0, superior, ancho, inferior)))

    return filas


def main() -> None:
    SALIDA.mkdir(exist_ok=True)
    generados: list[Path] = []

    for nombre, inicio in LAMINAS:
        fuente = BASE / nombre
        if not fuente.is_file():
            raise SystemExit(f"No existe: {fuente}")

        for offset, trozo in enumerate(recortar_en_cuatro(fuente)):
            numero = inicio + offset
            destino = SALIDA / f"pregunta_{numero:02d}.jpg"
            trozo.save(destino, quality=95, optimize=True)
            generados.append(destino)

    print(f"Generadas {len(generados)} imágenes en {SALIDA}")
    for ruta in generados:
        with Image.open(ruta) as im:
            print(f"  {ruta.name}: {im.size[0]}x{im.size[1]}")


if __name__ == "__main__":
    main()