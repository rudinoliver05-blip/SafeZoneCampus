<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50 antialiased">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Login | SafeCampus</title>
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS CDN (Guarantees styles will work immediately) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'sans-serif'] },
                }
            }
        }
    </script>

    <!-- Livewire Styles -->
    @livewireStyles
</head>
<body class="h-full font-sans text-slate-900">

    <!-- This calls your Livewire component! -->
    <!-- Note: change 'auth.teacher-login' if you saved your component in a different folder -->
    <livewire:teacher.login />

    <!-- Livewire Scripts -->
    @livewireScripts
</body>
</html>