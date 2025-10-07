// Main JavaScript file
document.addEventListener('DOMContentLoaded', function() {
    // Toggle delivery address field
    const deliveryTypeRadios = document.querySelectorAll('input[name="delivery_type"]');
    const deliveryAddressDiv = document.getElementById('delivery-address');
    
    if (deliveryTypeRadios && deliveryAddressDiv) {
        deliveryTypeRadios.forEach(radio => {
            radio.addEventListener('change', function() {
                deliveryAddressDiv.style.display = 
                    this.value === 'delivery' ? 'block' : 'none';
            });
        });
    }
    
    // Form validation
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const requiredFields = this.querySelectorAll('[required]');
            let isValid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.style.borderColor = 'red';
                } else {
                    field.style.borderColor = '';
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                alert('Please fill in all required fields');
            }
        });
    });
    
    // Cart quantity adjustments
    document.querySelectorAll('.cart-quantity').forEach(input => {
        input.addEventListener('change', function() {
            const productId = this.dataset.productId;
            const newQuantity = parseInt(this.value);
            
            if (newQuantity > 0 && newQuantity <= 10) {
                // Update cart via AJAX or session
                fetch('/api/update_cart.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        product_id: productId,
                        quantity: newQuantity
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    }
                });
            }
        });
    });
});