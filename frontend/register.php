<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - Plataforma WhatsApp</title>
    <link rel="icon" href="assets/img/logo_circulo.png" type="image/png">
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
    </style>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
    <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-md">
        <img src="assets/img/logo_horizontal.png" alt="David Ortiz Agencia" class="mx-auto mb-6" style="height:46px;width:auto;">
        <h2 class="text-3xl font-bold text-center text-gray-800 mb-6">Registrarse</h2>
        <div id="message-container" class="text-center mb-4">
            <!-- Los mensajes de éxito/error se mostrarán aquí -->
        </div>
        <form id="registerForm" class="space-y-4">
            <div>
                <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Nombre Completo</label>
                <input type="text" id="name" name="name" required class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-green-500 focus:border-green-500 sm:text-sm">
            </div>
            <div>
                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Correo Electrónico</label>
                <input type="email" id="email" name="email" required class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-green-500 focus:border-green-500 sm:text-sm">
            </div>
            <div>
                <label for="whatsapp" class="block text-sm font-medium text-gray-700 mb-1">Número de WhatsApp (Opcional)</label>
                <input type="tel" id="whatsapp" name="whatsapp" class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-green-500 focus:border-green-500 sm:text-sm" placeholder="Ej: 573001234567">
            </div>
            <div>
                <label for="username" class="block text-sm font-medium text-gray-700 mb-1">Nombre de Usuario</label>
                <input type="text" id="username" name="username" required class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-green-500 focus:border-green-500 sm:text-sm">
            </div>
            <div>
                <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Contraseña</label>
                <input type="password" id="password" name="password" required class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-green-500 focus:border-green-500 sm:text-sm">
            </div>
            <div>
                <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-1">Confirmar Contraseña</label>
                <input type="password" id="confirm_password" name="confirm_password" required class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-green-500 focus:border-green-500 sm:text-sm">
            </div>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                <p class="text-sm font-medium text-gray-700 w-full">Permisos iniciales:</p>
                <label class="inline-flex items-center">
                    <input type="checkbox" name="chat_access" value="1" checked class="rounded border-gray-300 text-green-600 shadow-sm focus:border-green-300 focus:ring focus:ring-green-200 focus:ring-opacity-50">
                    <span class="ml-2 text-sm text-gray-700">Chat</span>
                </label>
                <label class="inline-flex items-center">
                    <input type="checkbox" name="contacts_access" value="1" checked class="rounded border-gray-300 text-green-600 shadow-sm focus:border-green-300 focus:ring focus:ring-green-200 focus:ring-opacity-50">
                    <span class="ml-2 text-sm text-gray-700">Contactos</span>
                </label>
                <label class="inline-flex items-center">
                    <input type="checkbox" name="templates_access" value="1" checked class="rounded border-gray-300 text-green-600 shadow-sm focus:border-green-300 focus:ring focus:ring-green-200 focus:ring-opacity-50">
                    <span class="ml-2 text-sm text-gray-700">Plantillas</span>
                </label>
                <label class="inline-flex items-center">
                    <input type="checkbox" name="robots_access" value="1" checked class="rounded border-gray-300 text-green-600 shadow-sm focus:border-green-300 focus:ring focus:ring-green-200 focus:ring-opacity-50">
                    <span class="ml-2 text-sm text-gray-700">Robots</span>
                </label>
            </div>
            <label class="flex items-start gap-2 text-xs text-gray-600">
                <input type="checkbox" name="terms_accept" value="1" required class="mt-0.5 rounded border-gray-300 text-green-600 shadow-sm focus:border-green-300 focus:ring focus:ring-green-200 focus:ring-opacity-50">
                <span>
                    Acepto los
                    <a href="terminos.php" target="_blank" rel="noopener" class="font-medium text-green-600 hover:text-green-700">términos y condiciones</a>
                    y la
                    <a href="privacidad.php" target="_blank" rel="noopener" class="font-medium text-green-600 hover:text-green-700">política de privacidad</a>.
                </span>
            </label>
            <div>
                <button
                    type="submit"
                    class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 transition duration-300 ease-in-out"
                >
                    Registrar
                </button>
            </div>
        </form>
        <p class="mt-6 text-center text-sm text-gray-600">
            ¿Ya tienes una cuenta?
            <a href="login.php" class="font-medium text-green-600 hover:text-green-700 transition duration-300 ease-in-out">
                Inicia sesión aquí
            </a>
        </p>
    </div>

    <script>
        document.getElementById('registerForm').addEventListener('submit', async function(event) {
            event.preventDefault(); // Evita el envío tradicional del formulario

            const messageContainer = document.getElementById('message-container');
            messageContainer.innerHTML = ''; // Limpia mensajes anteriores
            messageContainer.className = 'text-center mb-4'; // Restablece clases

            const formData = new FormData(this);
            formData.append('action', 'register'); // Añade la acción de registro explícitamente

            try {
                const response = await fetch('auth_process.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json(); // Espera una respuesta JSON

                if (result.success) {
                    messageContainer.innerHTML = `<span class="text-green-600">${result.message}</span>`;
                    messageContainer.classList.add('text-green-600');
                    // Redirige después de un breve retraso para que el usuario vea el mensaje
                    setTimeout(() => {
                        window.location.href = 'login.php';
                    }, 2000); // Redirige después de 2 segundos
                } else {
                    messageContainer.innerHTML = `<span class="text-red-500">${result.error}</span>`;
                    messageContainer.classList.add('text-red-500');
                }
            } catch (error) {
                console.error('Error:', error);
                messageContainer.innerHTML = `<span class="text-red-500">Ocurrió un error inesperado al procesar tu solicitud.</span>`;
                messageContainer.classList.add('text-red-500');
            }
        });
    </script>
</body>
</html>
