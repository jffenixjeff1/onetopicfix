# Plugin local_onetopicfix

Este plugin local de Moodle permite realizar **cambios masivos o selectivos en el formato de los cursos**, especialmente útil para trabajar con el formato `onetopic` y su configuración de pestañas (`tabsview`).

## ✅ Características principales

- Cambiar el **formato de curso actual** (por ejemplo, de `tiles` a `onetopic`).
- Si el nuevo formato es `onetopic`, puedes definir si las pestañas deben verse:
  - Horizontal (`tabsview = 0`)
  - Vertical (`tabsview = 1`)
- Aplicar los cambios a:
  - Todos los cursos con un formato específico.
  - Un solo curso (por ID).
  - Una lista de IDs separados por coma (`1,5,10`).
  - Un rango de cursos (`100-200`).

## 📦 Instalación

1. Coloca la carpeta `onetopicfix` en:
   ```
   /local/onetopicfix
   ```

2. Ve a **Administración del sitio > Extensiones > Vista general de plugins**.

3. Moodle detectará el plugin y te pedirá actualizar la base de datos.

## 🔧 Uso

1. Accede al plugin desde:
   ```
   Administración del sitio > Plugins locales > Conversor de formato de curso Onetopic
   ```

2. Completa el formulario:

   - Selecciona el **formato actual** de los cursos.
   - Elige el **nuevo formato** que deseas aplicar.
   - Si es `onetopic`, podrás cambiar la vista de pestañas (`tabsview`).
   - Ingresa los **IDs de los cursos** a cambiar, separados por comas o usando un rango.

3. Presiona “✅ Aplicar cambio”.

## 🧠 Notas

- Este plugin no borra datos ni actividades.
- Solo cambia el formato del curso y, opcionalmente, el valor `tabsview`.

## 🗣 Idiomas soportados

- Español (`es`)
- Inglés (`en`, opcional)

## 💻 Requisitos

- Moodle 4.1 o superior
