HEIMORA WEB SHOP – TASKS 1 TO 5

HOW TO RUN
1. Install XAMPP, MAMP, or another PHP 8+ environment.
2. Copy the complete myWebShop folder into the web server document root (for example, htdocs).
3. Start Apache.
4. Open http://localhost/myWebShop/ in your browser.
5. The project uses JSON files in data/ for products, categories, users, and orders. The web server must have write permission for the data/ folder (users, orders and discount settings), e.g. chmod -R 777 data.

TASK 1 – SHOPPING CART
- Cart symbol in the top-right corner: empty cart icon at the beginning, a different icon with the number of items once products were added.
- shoppingCart.php lists all selected items with amount, price per item, line total, net amount, VAT (19 %) and total price. Amounts can be changed and items removed or the cart emptied.
- Only logged-in customers can order; otherwise login/registration is offered and the cart is kept. After the login the customer returns to the cart.
- Orders are saved persistently in data/orders.json. Concept: "Heimora Web Shop - Task 5 Shopping Cart Concept.pdf".

TASK 2 – MANAGING ORDERS
- Administrator login: user "Admin", password "HeimoraAdmin1" (the account is created automatically on the first page load).
- Customer (customer.php): every order shows its state (Ordered, Shipped not received, Finished, Rejected, Canceled). The customer can cancel an order as long as it has not been sent. After it has been sent, the customer confirms "I received it" and the order becomes Finished. A rejection reason is shown at the customer's side.
- Administrator (admin.php): views for New, In process, Rejected/canceled and Finished orders. After the login the new orders are shown. The administrator can start processing, mark an order as sent, or reject it (a reason is required).
- Customers (adminCustomers.php): the administrator can block and unblock customers. A blocked customer sees a disabled order button with the text "Your account is blocked by the administrator." The block is also checked on the server.
- Allowed state changes are defined once in includes/orders.php (TRANSITIONS) and checked on the server for every click; customers can only change their own orders.

TASK 3 – DISCOUNTS
- Every 10th order of a customer is discounted by 10 %, every 20th order by 20 % (the 20th order gets 20 %, the discounts are not added).
- Orders are counted per customer; canceled and rejected orders do not count.
- The discount is shown in the shopping cart before the order (subtotal, discount, net, VAT, total) and is saved with the order.
- Optional: the administrator can change the rules on adminCustomers.php (every n-th order and percentage, 0 = off). Settings are stored in data/settings.json.
- Files: includes/discount.php, includes/orders.php, admin.php, adminCustomers.php, data/settings.json. Changed: includes/cart.php, includes/auth.php, includes/functions.php, login.php, shoppingCart.php, customer.php, mystyle.css.
- The web server needs write permission for the whole data/ folder (also settings.json).
- Tested: 10th and 20th order discounts, no cancel after sending, rejection needs a reason, blocked customers cannot order, a customer cannot change another customer's order.

TASK 4 – THREE ADDITIONAL FEATURES
1. Product search and filters (search.php): search product names/descriptions, filter by category, and set a maximum price.
2. Customer wishlist (wishlist.php): save products and remove them later. The wishlist is stored in the PHP session, so it lasts for the active browser session and is not a permanent account wishlist.
3. Recently viewed products: after opening a product detail page, the product is added to a session-based list (up to five products). The homepage displays the viewed products as responsive cards with product images, names, prices, and links to the product details. The section appears after at least one product has been viewed in the current session.

TASK 5 – TESTING
The PHP files were checked with PHP 8.4.24 using php -l. The following pages were requested from PHP's built-in local web server and returned HTTP 200: homepage, search page, search with a keyword, wishlist, furniture category, product detail, and shopping cart. The customer page correctly redirected to login when no user was authenticated (HTTP 302). The wishlist add flow was tested with a session cookie and CSRF token; the saved product appeared on the wishlist page.

MANUAL TESTS TO COMPLETE BEFORE PRESENTATION
- Register a new account and log in.
- Add a product to the cart; update quantity; remove a product; empty the cart.
- Place an order while logged in and verify it appears under My Account.
- Try checkout while logged out; verify login is requested and the cart remains available.
- Add/remove a wishlist item and confirm it remains while navigating within the same session.
- Search for “sofa”; test category and maximum-price filters.
- Open two or more product pages and confirm Recently viewed appears on the homepage.
- Test the pages on a narrow/mobile browser width and check that links, buttons, and forms remain usable.

LIMITATIONS / HONEST NOTES
- Wishlist and recently viewed products use PHP sessions; they are not synchronized between devices and are not permanent user-account data.
- The project has no real payment gateway, delivery integration, or production database.
- The included seller details are demonstration data and should be replaced with real business information before any public launch.
- This package contains Tasks 2 and 3 (orders, admin, discounts) and the Task 4 features with a Task 5 test report. Complete the manual tests above with your team before the class presentation.

TEAM MEMBERS:
1. Meenakshi Jaiswal
2. Hamnah Fahad
3. Sajib Uajjal


Task 4 UX improvements (18 December 2026)
- The collection list is now available below search results and is saved in browser localStorage, so it remains when navigating between supported pages.
- Adding an item to the shopping cart returns the customer to the page they were browsing and shows a small confirmation notification. The cart icon/count is updated; the cart page opens only when the customer clicks the cart icon.
- Wishlist add/remove actions return to the page the customer was browsing and show a confirmation notification.
- Cart and wishlist actions continue to use POST requests and CSRF protection.
