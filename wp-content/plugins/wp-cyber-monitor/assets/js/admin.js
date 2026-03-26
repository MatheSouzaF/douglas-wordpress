(function($) {
    'use strict';

    var $status = $('#wpcm-status');

    function setStatus(msg, type) {
        $status.text(msg).css('color', type === 'error' ? '#e74c3c' : (type === 'success' ? '#27ae60' : '#666'));
    }

    // Run scan buttons
    $('[data-scan]').on('click', function() {
        var $btn = $(this);
        var scanType = $btn.data('scan');

        $btn.prop('disabled', true);
        setStatus('Executando varredura ' + scanType + '...', 'info');

        $.post(wpcm.ajax_url, {
            action: 'wpcm_run_scan',
            nonce: wpcm.nonce,
            scan_type: scanType
        })
        .done(function(res) {
            if (res.success) {
                setStatus('Varredura concluida! Score: ' + res.data.score_geral + '/100', 'success');
                setTimeout(function() { location.reload(); }, 1500);
            } else {
                setStatus('Erro: ' + (res.data || 'Falha na varredura'), 'error');
            }
        })
        .fail(function() {
            setStatus('Erro de conexao', 'error');
        })
        .always(function() {
            $btn.prop('disabled', false);
        });
    });

    // Send report button
    $('#wpcm-send-report').on('click', function() {
        var $btn = $(this);
        $btn.prop('disabled', true);
        setStatus('Enviando relatorio...', 'info');

        $.post(wpcm.ajax_url, {
            action: 'wpcm_send_report',
            nonce: wpcm.nonce
        })
        .done(function(res) {
            if (res.success) {
                setStatus('Relatorio enviado com sucesso!', 'success');
            } else {
                setStatus('Erro: ' + (res.data || 'Falha ao enviar'), 'error');
            }
        })
        .fail(function() {
            setStatus('Erro de conexao', 'error');
        })
        .always(function() {
            $btn.prop('disabled', false);
        });
    });

})(jQuery);
