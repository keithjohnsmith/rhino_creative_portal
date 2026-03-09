<?php
// If already logged in, redirect to appropriate dashboard
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

startSecureSession();

if (isLoggedIn()) {
    if (isAccountManager()) {
        header('Location: ' . BASE_PATH);
    } else {
        header('Location: ' . BASE_PATH . 'client/dashboard');
    }
    exit;
}

$error = $_GET['error'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Rhino Creative Portal</title>
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Google Fonts - Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Phosphor Icons -->
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }
        
        /* Glassmorphism effect */
        .glass {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }
        
        /* Floating animation */
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }
        
        .float-animation {
            animation: float 6s ease-in-out infinite;
        }
    </style>
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        navy: {
                            DEFAULT: '#0F172A',
                            50: '#F8FAFC',
                            100: '#F1F5F9',
                            200: '#E2E8F0',
                            300: '#CBD5E1',
                            400: '#94A3B8',
                            500: '#64748B',
                            600: '#475569',
                            700: '#334155',
                            800: '#1E293B',
                            900: '#0F172A',
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-gradient-to-br from-slate-900 via-slate-800 to-slate-950 min-h-screen flex items-center justify-center p-4">
    
    <!-- Background Decorative Elements -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
        <div class="absolute top-20 left-20 w-96 h-96 bg-blue-500/10 rounded-full blur-3xl float-animation"></div>
        <div class="absolute bottom-20 right-20 w-96 h-96 bg-purple-500/10 rounded-full blur-3xl float-animation" style="animation-delay: -3s;"></div>
    </div>
    
    <!-- Login Container -->
    <div class="relative z-10 w-full max-w-md">
        
        <!-- Logo Section -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-20 h-20 bg-white rounded-2xl shadow-2xl mb-4">
                <i class="ph-bold ph-lightning text-slate-900 text-4xl"></i>
            </div>
            <h1 class="text-4xl font-bold text-white mb-2">Rhino Creative</h1>
            <p class="text-slate-400">Portal Login</p>
        </div>
        
        <!-- Login Card -->
        <div class="glass border border-white/20 shadow-2xl rounded-3xl p-8">
            
            <!-- Error Message -->
            <?php if ($error): ?>
            <div class="mb-6 bg-red-500/10 border border-red-500/20 rounded-xl p-4 flex items-center space-x-3">
                <i class="ph-bold ph-warning text-red-400 text-xl"></i>
                <p class="text-red-300 text-sm">
                    <?php
                    switch ($error) {
                        case 'invalid':
                            echo 'Invalid email or password';
                            break;
                        case 'inactive':
                            echo 'Your account has been deactivated';
                            break;
                        case 'required':
                            echo 'Please login to continue';
                            break;
                        default:
                            echo 'An error occurred. Please try again.';
                    }
                    ?>
                </p>
            </div>
            <?php endif; ?>
            
            <!-- Login Form -->
            <form method="POST" action="<?= BASE_PATH ?>api/login" class="space-y-6">
                
                <!-- Email Field -->
                <div>
                    <label for="email" class="block text-sm font-semibold text-white mb-2">
                        Email or Username
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="ph-bold ph-user text-slate-400"></i>
                        </div>
                        <input 
                            type="text" 
                            id="email" 
                            name="email" 
                            required
                            autocomplete="username"
                            placeholder="email@example.com or username"
                            class="w-full pl-12 pr-4 py-3 bg-white/10 border border-white/20 rounded-xl text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-white/30 focus:bg-white/20 transition-all"
                        >
                    </div>
                    <p class="text-xs text-slate-400 mt-1">Enter your email address or username</p>
                </div>
                
                <!-- Password Field -->
                <div>
                    <label for="password" class="block text-sm font-semibold text-white mb-2">
                        Password
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="ph-bold ph-lock text-slate-400"></i>
                        </div>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            required
                            autocomplete="current-password"
                            placeholder="••••••••"
                            class="w-full pl-12 pr-4 py-3 bg-white/10 border border-white/20 rounded-xl text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-white/30 focus:bg-white/20 transition-all"
                        >
                    </div>
                </div>
                
                <!-- Remember Me & Forgot Password -->
                <div class="flex items-center justify-between">
                    <label class="flex items-center space-x-2 cursor-pointer">
                        <input 
                            type="checkbox" 
                            name="remember" 
                            class="w-4 h-4 rounded border-white/20 bg-white/10 text-white focus:ring-2 focus:ring-white/30"
                        >
                        <span class="text-sm text-slate-300">Remember me</span>
                    </label>
                    <a href="#" class="text-sm text-slate-300 hover:text-white transition-colors">
                        Forgot password?
                    </a>
                </div>
                
                <!-- Submit Button -->
                <button 
                    type="submit"
                    class="w-full px-6 py-3 bg-white text-slate-900 rounded-xl font-bold hover:bg-slate-100 hover:shadow-xl hover:-translate-y-0.5 transition-all flex items-center justify-center space-x-2"
                >
                    <span>Sign In</span>
                    <i class="ph-bold ph-arrow-right"></i>
                </button>
                
            </form>
            
        </div>
        
        <!-- Footer -->
        <p class="text-center text-slate-500 text-sm mt-6">
            © 2026 Rhino Creative. All rights reserved.
        </p>
        
    </div>
    
</body>
</html>
