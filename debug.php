<script>
    // No seu arquivo JavaScript atual, modifique a função AJAX:
$.ajax({
    url: 'get_chamado.php',
    type: 'GET',
    data: { id: id, action: 'view' },
    success: function(response) {
        modalContent.html(response);
    },
    error: function(xhr, status, error) {
        console.error("Erro AJAX:", status, error);
        console.error("URL:", 'get_chamado.php?id=' + id + '&action=view');
        modalContent.html('<p class="text-danger">Erro ao carregar. Verifique console.</p>');
    }
});
</script>