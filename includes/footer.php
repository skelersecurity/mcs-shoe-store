<?php
/**
 * Footer Include
 */
?>
    <footer class="bg-[#111111] text-white ">
        <div class="max-w-[1440px] mx-auto px-4 lg:px-20 py-16">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-12">
                <!-- Brand -->
                <div>
                    <img src="<?= url('mcs-logo.svg') ?>" alt="MCS" class="h-10 w-auto brightness-0 invert mb-4">
                    <p class="text-gray-400 mb-6">Premium footwear crafted for comfort and style. Experience luxury in every step.</p>
                    <div class="flex gap-4">
                        <a href="#" class="w-10 h-10 rounded-full bg-white/10 flex items-center justify-center hover:bg-[#C1121F] transition-colors">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" class="w-10 h-10 rounded-full bg-white/10 flex items-center justify-center hover:bg-[#C1121F] transition-colors">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="#" class="w-10 h-10 rounded-full bg-white/10 flex items-center justify-center hover:bg-[#C1121F] transition-colors">
                            <i class="fab fa-twitter"></i>
                        </a>
                    </div>
                </div>
                
<!-- Quick Links -->
<div>
    <h4 class="font-semibold mb-4">Quick Links</h4>
    <ul class="space-y-2 text-gray-400">
        <li><a href="<?= url('index.php') ?>" class="hover:text-white transition-colors">Home</a></li>
        <?php foreach ($categories as $cat): ?>
        <li><a href="<?= url('category.php?slug=' . $cat['slug']) ?>" class="hover:text-white transition-colors"><?= $cat['name'] ?></a></li>
        <?php endforeach; ?>
    </ul>
</div>

<!-- Customer Service -->
<div>
    <h4 class="font-semibold mb-4">Customer Service</h4>
    <ul class="space-y-2 text-gray-400">
        <li><a href="<?= url('track-order.php') ?>" class="hover:text-white transition-colors">Track Order</a></li>
        <li><a href="#" class="hover:text-white transition-colors">Contact Us</a></li>
        <li><a href="#" class="hover:text-white transition-colors">Shipping Info</a></li>
        <li><a href="#" class="hover:text-white transition-colors">Returns & Exchanges</a></li>
        <li><a href="#" class="hover:text-white transition-colors">Size Guide</a></li>
        <li><a href="#" class="hover:text-white transition-colors">FAQ</a></li>
    </ul>
</div>

<!-- Newsletter -->
<div>
    <h4 class="font-semibold mb-4">Newsletter</h4>
    <p class="text-gray-400 mb-4">Subscribe for exclusive offers and updates.</p>
    <form action="<?= url('subscribe.php') ?>" method="POST" class="flex gap-2">
                        <input type="email" name="email" placeholder="Your email" required
                            class="flex-1 px-4 py-2 rounded-lg bg-white/10 border border-white/20 focus:outline-none focus:border-[#C1121F] text-white placeholder-gray-500">
                        <button type="submit" class="px-4 py-2 bg-[#C1121F] rounded-lg hover:bg-[#9B0F18] transition-colors">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </form>
                </div>
            </div>
            
            <div class="border-t border-white/10 mt-12 pt-8 flex flex-col md:flex-row justify-between items-center gap-4">
                <p class="text-gray-400 text-sm">© <?= date('Y') ?> MCS. All rights reserved.</p>
                <div class="flex gap-6 text-sm text-gray-400">
                    <a href="#" class="hover:text-white transition-colors">Privacy Policy</a>
                    <a href="#" class="hover:text-white transition-colors">Terms of Service</a>
                </div>
            </div>
            <!-- Crafted with ❤️ by SkelerSecurity -->
        </div>
    </footer>
    
    <!-- Flash Messages -->
    <?php if ($error = flash('error')): ?>
    <div class="fixed bottom-4 right-4 bg-red-500 text-white px-6 py-3 rounded-lg shadow-lg z-50">
        <?= $error ?>
    </div>
    <?php endif; ?>
    
    <?php if ($success = flash('success')): ?>
    <div class="fixed bottom-4 right-4 bg-green-500 text-white px-6 py-3 rounded-lg shadow-lg z-50">
        <?= $success ?>
    </div>
    <?php endif; ?>

    <!-- Scripts -->
</body>
</html>
