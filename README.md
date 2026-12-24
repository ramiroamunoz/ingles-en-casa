# Idiomas en casa: inglés e italiano

Aplicación web configurable para aprender inglés o italiano, pensada para hispanohablantes de todas las edades. Funciona en un hosting compartido con PHP y MySQL, sin servicios de pago ni inteligencia artificial.

Es un solo programa con un curso por idioma. El instalador pregunta cuál enseñar, y cada curso usa su propia base de datos.

## Qué incluye el curso de inglés

- 32 lecturas de A1 a C2 e infantiles, con traducción por párrafo, vocabulario y preguntas. La mitad son clásicos de dominio público.
- 60 phrasal verbs y 60 expresiones con usos, ejemplos y errores frecuentes de hispanohablantes.
- Diccionario personal y repaso espaciado con seis tipos de ejercicio.
- Lectura académica: ocho textos con oraciones analizadas, diccionario de 82 entradas con su función discursiva, resaltado de conectores, cautela, voz pasiva y nominalizaciones, y configuración propia.
- Documentos propios en PDF, DOCX o TXT: se leen en el navegador y se convierten en ejercicios mediante reglas, sin IA.
- 80 ejercicios en diez categorías: tiempos verbales, preposiciones, conectores, collocations y otras.
- Constructor de sesiones y modo automático según las palabras pendientes, los errores y el nivel.
- Prueba de nivel, perfiles de configuración y seguimiento del progreso.
- Cuentas para niños, adolescentes y adultos, un editor de contenidos, importación y exportación en texto y CSV, y copias de seguridad.
- Interfaz en español e inglés.

## Qué incluye el curso de italiano

Las mismas pantallas y funciones, con un contenido propio y más breve:

- 19 lecturas de A1 a C2 e infantiles. Cinco son fragmentos originales de Collodi, De Amicis, Pirandello y Manzoni.
- 40 fichas de verbos con partícula y pronominales (andarsene, farcela, tirare su) y 32 expresiones.
- Cuatro lecturas académicas con oraciones analizadas y un diccionario académico de 48 entradas.
- 64 ejercicios en diez categorías, entre ellas los falsos amigos con el español.
- Prueba de nivel de 24 preguntas.

## Agregar otro idioma

Copie `app/cursos/it.php`, adapte sus reglas, cree `datos/cursos/xx/` con la misma estructura y agregue el idioma a `cursos()` en `app/nucleo/curso.php`.

## Requisitos

PHP 8.1 o superior, con `pdo_mysql` y `mbstring`, y MySQL 5.7 o MariaDB 10.4 en adelante. No usa Composer ni Node.

## Instalación

Copie los archivos en la carpeta del sitio, cree una base de datos vacía y abra la dirección en el navegador: el asistente hace el resto. [LEEME.txt](LEEME.txt) explica cada paso en cPanel y cómo actualizar sin perder datos.

## Cómo está organizada

| Carpeta | Contenido |
| --- | --- |
| `app/cursos` | Un archivo por idioma: reglas del lenguaje académico, enunciados y nombres |
| `app/contenido` | Qué se aprende: textos, vocabulario, fichas |
| `app/metodologia` | Cómo se aprende: cada archivo de `ejercicios` y `modalidades` es un tipo de actividad |
| `app/configuracion` | Quién decide: `catalogo.php` reúne las opciones del panel |
| `app/controladores`, `vistas` | Pantallas |
| `datos` | Contenido inicial en texto simple y estructura de la base |

## Datos privados

`config.php` contiene la contraseña de la base y nunca debe subirse; `.gitignore` ya lo excluye, junto con las sesiones, las copias de seguridad y el registro de errores.

## Derechos

El código, las traducciones, los ejercicios, los dibujos y los textos actuales no tienen licencia abierta: todos los derechos reservados. Los textos clásicos son de dominio público y proceden de [Standard Ebooks](https://standardebooks.org) (inglés) y [Project Gutenberg](https://www.gutenberg.org) (italiano), cuyas ediciones se citan en cada lectura. Las lecturas académicas incluyen informes de la serie MMWR (CDC), de dominio público. PDF.js (Apache 2.0), fflate (MIT) y la lista de palabras SCOWL conservan sus licencias junto a sus archivos. Las tipografías usan la SIL Open Font License, incluida en `recursos/fuentes`.
