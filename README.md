# MCS E-commerce - PurePHP + SQLite

> **Crafted with ❤️ by SkelerSecurity**

A complete e-commerce website built with Pure PHP and SQLite.

## Features

- **Frontend**
  - Homepage with featured products and categories
  - Category pages with filters
  - Product detail pages
  - Shopping cart
  - Checkout with order creation
  - Order confirmation

- **Admin Panel**
  - Dashboard with statistics
  - Product management (CRUD)
  - Category management (CRUD)
  - Order management with status updates
  - Banner management (customizable promotional banners)
  - Newsletter subscribers
  - Settings management

- **Database**
  - SQLite (auto-created)
  - No MySQL/PostgreSQL required
  - Portable database file

## Installation

1. **Copy to XAMPP htdocs:**
   ```
   Copy the entire 'mcs' folder to: C:\xampp\htdocs\
   ```

2. **Start XAMPP:**
   - Open XAMPP Control Panel
   - Start Apache

3. **Access the site:**
   - Homepage: http://localhost/mcs/
   - Admin: http://localhost/mcs/Admin/

4. **Admin Credentials:**
   - Email: `admin@mcs.com`
   - Password: `admin123`

## Database

The SQLite database is automatically created at:
```
C:\Users\user\Documents\XAMP\htdocs\mcs\database\mcs.db
```

**To reset the database:**
1. Delete the `mcs.db` file
2. Refresh any page - database will be recreated with seed data

## Tailwind CSS Note

This project uses Tailwind CSS CDN for development simplicity. 

**For Development/Local Use:**
- The CDN works perfectly fine
- No additional setup required

**For Production:**
If deploying to production, consider installing Tailwind properly:

```bash
# Install Tailwind CSS
npm install -D tailwindcss
npx tailwindcss init

# Configure tailwind.config.js
module.exports = {
  content: ["./**/*.php"],
  theme: { extend: {} },
  plugins: [],
}

# Build CSS
npx tailwindcss -i ./src/input.css -o ./css/output.css --minify
```

Then replace the CDN script with the compiled CSS:
```html
<link href="css/output.css" rel="stylesheet">
```

## File Structure

```
mcs/
├── config/
│   ├── database.php      # Database connection & initialization
│   ├── session.php       # Session management (full string IDs)
│   └── functions.php     # Helper functions
├── includes/
│   ├── header.php        # Frontend header
│   └── footer.php        # Frontend footer
├── Admin/
│   ├── includes/
│   │   ├── header.php    # Admin header
│   │   └── footer.php    # Admin footer
│   ├── index.php         # Dashboard
│   ├── login.php         # Admin login
│   ├── logout.php        # Logout handler
│   ├── products.php      # Product management
│   ├── categories.php    # Category management
│   ├── orders.php        # Order management
│   ├── banners.php       # Banner management
│   ├── subscribers.php   # Newsletter subscribers
│   └── settings.php      # Site settings
├── index.php             # Homepage
├── category.php          # Category listing
├── product.php           # Product detail
├── cart.php              # Shopping cart
├── checkout.php          # Checkout page
├── cart-add.php          # Add to cart handler
├── cart-update.php       # Update cart handler
├── cart-remove.php       # Remove from cart handler
├── checkout-process.php  # Checkout processor
├── order-confirmation.php # Order success page
├── subscribe.php         # Newsletter subscription
├── favicon.svg           # Site favicon
└── database/
    └── mcs.db            # SQLite database (auto-created)
```

## Session IDs

Session IDs are complete strings (not just integers):
```
Format: MCS-{timestamp}-{random_hex}-{hash}
Example: MCS-1743612345-a3f5b2c8d9e1f4a7-7d8e9f0a1b2c3d4e5f6a7b8c9d0e1f2a
```

## Customization

### Change Colors
Edit the color values in the PHP files:
- Primary: `#C1121F` (Red)
- Secondary: `#111111` (Black)
- Background: `#F8F9FB` (Light Gray)

### Add Products
1. Go to Admin → Products
2. Click "Add Product"
3. Fill in details
4. Use Unsplash photo IDs for images

### Create Banners
1. Go to Admin → Banners
2. Click "Add Banner"
3. Customize title, subtitle, colors, button
4. Set position (Home/Category/All)
5. Choose sort order

## Troubleshooting

**Database not created:**
- Ensure `database/` folder has write permissions
- Check Apache error logs

**Session not working:**
- Clear browser cookies
- Check if PHP sessions are enabled

**Images not loading:**
- Internet connection required (Unsplash CDN)
- Check browser console for errors

## Support

For issues or questions, check:
- XAMPP logs: `C:\Users\user\Documents\XAMP\apache\logs\error.log`
- PHP errors: Enable in php.ini with `display_errors = On`
