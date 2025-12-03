function showConfirmDialog(title, message, confirmCallback) {
    // Create dialog elements
    const overlay = document.createElement('div');
    overlay.className = 'dialog-overlay';
    
    const dialog = document.createElement('div');
    dialog.className = 'dialog-box';
    
    const dialogTitle = document.createElement('div');
    dialogTitle.className = 'dialog-title';
    dialogTitle.textContent = title;
    
    const dialogMessage = document.createElement('div');
    dialogMessage.className = 'dialog-message';
    dialogMessage.textContent = message;
    
    const buttonContainer = document.createElement('div');
    buttonContainer.className = 'dialog-buttons';
    
    const cancelButton = document.createElement('button');
    cancelButton.className = 'dialog-btn dialog-btn-cancel';
    cancelButton.textContent = 'Cancel';
    
    const confirmButton = document.createElement('button');
    confirmButton.className = 'dialog-btn dialog-btn-confirm';
    confirmButton.textContent = 'Confirm';
    
    // Construct dialog
    buttonContainer.appendChild(cancelButton);
    buttonContainer.appendChild(confirmButton);
    
    dialog.appendChild(dialogTitle);
    dialog.appendChild(dialogMessage);
    dialog.appendChild(buttonContainer);
    
    overlay.appendChild(dialog);
    document.body.appendChild(overlay);
    
    // Show dialog with animation
    requestAnimationFrame(() => {
        overlay.style.display = 'flex';
        overlay.style.opacity = '0';
        requestAnimationFrame(() => {
            overlay.style.transition = 'opacity 0.2s ease-out';
            overlay.style.opacity = '1';
        });
    });
    
    // Handle button clicks
    cancelButton.onclick = () => {
        closeDialog();
    };
    
    confirmButton.onclick = () => {
        closeDialog();
        confirmCallback();
    };
    
    // Close dialog function
    function closeDialog() {
        overlay.style.opacity = '0';
        setTimeout(() => {
            document.body.removeChild(overlay);
        }, 200);
    }
}

function confirmDelete(type, id, name) {
    showConfirmDialog(
        `Delete ${type}`,
        `Are you sure you want to delete ${type.toLowerCase()} "${name}"? This action cannot be undone.`,
        () => {
            window.location.href = `../php/delete_${type.toLowerCase()}.php?id=${id}`;
        }
    );
    return false;
}