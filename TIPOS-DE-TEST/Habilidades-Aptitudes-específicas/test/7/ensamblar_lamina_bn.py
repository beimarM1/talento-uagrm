#!/usr/bin/env python3
"""Convierte las tres láminas escaneadas a blanco y negro y las coloca en fila horizontal."""

from __future__ import annotations

from pathlib import Path

from PIL import Image, ImageEnhance, ImageOps

BASE = Path(__file__).resolve().parent
FUENTES = [
    "Escáner_20261111 (12)1.png",
    "Escáner_20261111 (13)111.png",
    "Escáner_20261111 (14)1232.png",
]
OUT_DIR = BASE / "mejoradas"
SEP = 24
UMBRAL_BLANCO = 172


def a_blanco_negro(imagen: Image.Image) -> Image.Image:
    if imagen.mode in ("RGBA", "LA"):
        fondo = Image.new("RGB", imagen.size, (255, 255, 255))
        fondo.paste(imagen, mask=imagen.split()[-1])
        imagen = fondo
    elif imagen.mode != "RGB":
        imagen = imagen.convert("RGB")

    gris = imagen.convert("L")
    gris = ImageOps.autocontrast(gris, cutoff=2)
    gris = ImageEnhance.Contrast(gris).enhance(1.7)

    return gris.point(lambda p: 255 if p > UMBRAL_BLANCO else 0, mode="L")


def escalar_a_altura(imagen: Image.Image, altura: int) -> Image.Image:
    if imagen.size[1] == altura:
        return imagen
    ancho = max(1, int(imagen.size[0] * altura / imagen.size[1]))

    return imagen.resize((ancho, altura), Image.Resampling.LANCZOS)


def main() -> None:
    OUT_DIR.mkdir(exist_ok=True)
    bloques: list[Image.Image] = []

    for nombre in FUENTES:
        ruta = BASE / nombre
        if not ruta.is_file():
            raise SystemExit(f"No existe la fuente: {ruta}")

        bn = a_blanco_negro(Image.open(ruta))
        bn.save(OUT_DIR / f"{ruta.stem}_bn.png", optimize=True)
        bloques.append(bn)

    altura = max(b.size[1] for b in bloques)
    bloques = [escalar_a_altura(b, altura) for b in bloques]
    ancho = sum(b.size[0] for b in bloques) + SEP * (len(bloques) - 1)
    lamina = Image.new("L", (ancho, altura), 255)

    x = 0
    for i, bloque in enumerate(bloques):
        lamina.paste(bloque, (x, 0))
        x += bloque.size[0] + (SEP if i < len(bloques) - 1 else 0)

    for destino in (OUT_DIR / "lamina_herramientas_a_z.png", BASE / "lamina_herramientas_a_z.png"):
        lamina.save(destino, optimize=True)

    print(f"Lamina horizontal B/N: {lamina.size[0]}x{lamina.size[1]} px -> {OUT_DIR / 'lamina_herramientas_a_z.png'}")


if __name__ == "__main__":
    main()