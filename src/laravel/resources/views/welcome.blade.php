<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laravel WordPress Boilerplate</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100">
    <div class="min-h-screen flex items-center justify-center">
        <div class="max-w-md mx-auto text-center">
            <h1 class="text-4xl font-bold text-gray-900 mb-4">Laravel WordPress</h1>
            <p class="text-gray-600 mb-8">Boilerplate successfully running!</p>
            <div class="space-y-4">
                <a href="/api/posts" class="btn btn-primary">View API Posts</a>
                <a href="/api/health" class="btn btn-secondary">Health Check</a>
            </div>
        </div>
    </div>
</body>
</html>
