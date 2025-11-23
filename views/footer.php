<?php
// views/footer.php
?>
    </div> <!-- Fecha .main-content -->
    
    <footer class="footer">
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> Network Manager - Desenvolvido por <strong>VIACORE</strong></p>
            <p>Sistema de Gerenciamento de Redes</p>
        </div>
    </footer>

    <style>
    .footer {
        background: var(--secondary);
        color: white;
        text-align: center;
        padding: 20px;
        margin-top: 40px;
        border-top: 1px solid var(--border);
    }

    .footer .container {
        max-width: 1200px;
        margin: 0 auto;
    }

    .footer p {
        margin: 5px 0;
        font-size: 0.875rem;
    }

    .footer strong {
        color: var(--primary);
    }
    </style>
</body>
</html>