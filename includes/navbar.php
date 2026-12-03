
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">

    <div class="container">

        <a class="navbar-brand" href="/inventory-system/dashboard.php">
            Inventory Management System
        </a>

        <button class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#navbarNav"
                aria-controls="navbarNav"
                aria-expanded="false"
                aria-label="Toggle navigation">

            <span class="navbar-toggler-icon"></span>

        </button>

        <div class="collapse navbar-collapse" id="navbarNav">

            <ul class="navbar-nav ms-auto">

                <li class="nav-item">
                    <a class="nav-link" href="/inventory-system/dashboard.php">
                        Dashboard
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="/inventory-system/products/list.php">
                        Products
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="/inventory-system/customers/list.php">
                        Customers
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="/inventory-system/suppliers/list.php">
                        Suppliers
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="/inventory-system/orders/list.php">
                        Orders
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="/inventory-system/order_items/list.php">
                        Order Items
                    </a>
                </li>

                <li class="nav-item dropdown">

                    <a class="nav-link dropdown-toggle"
                       href="#"
                       id="reportsDropdown"
                       role="button"
                       data-bs-toggle="dropdown"
                       aria-expanded="false">

                        Reports

                    </a>

                    <ul class="dropdown-menu"
                        aria-labelledby="reportsDropdown">

                        <li>
                            <a class="dropdown-item"
                               href="/inventory-system/reports/index.php">
                                Inventory Stock Report
                            </a>
                        </li>

                        <li>
                            <a class="dropdown-item"
                               href="/inventory-system/reports/sales.php">
                                Sales Report
                            </a>
                        </li>

                    </ul>

                </li>

            </ul>

        </div>

    </div>

</nav>
