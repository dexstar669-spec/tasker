$(function () {
    const API = '/api/tasks';
    let currentPage = 1;

    // ── Load tasks ──────────────────────────────────────────────
    function loadTasks(page) {
        page = page || 1;
        currentPage = page;

        const params = {};
        const search = $('#search').val().trim();
        const sort   = $('#sort').val();
        const perPage = $('#per-page').val();

        if (search) params.search = search;
        if (sort)   params.sort = sort;
        params.page = page;
        params.per_page = perPage;

        $.getJSON(API, params, function (res) {
            let tasks, pagination;

            // Paginated vs plain array
            if (Array.isArray(res)) {
                tasks = res;
                pagination = null;
            } else {
                tasks = res.data || [];
                pagination = res.pagination || null;
            }

            renderTasks(tasks);
            renderPagination(pagination);
        }).fail(function () {
            showMessage('Ошибка загрузки задач', 'error');
        });
    }

    // ── Render tasks ────────────────────────────────────────────
    function renderTasks(tasks) {
        const $list = $('#task-list');
        $list.empty();

        if (!tasks.length) {
            $list.html('<div class="empty-state">Задач не найдено</div>');
            return;
        }

        const priorityLabels = { low: 'Низкий', medium: 'Средний', high: 'Высокий' };
        const statusLabels   = { pending: 'Не выполнена', completed: 'Выполнена' };

        $.each(tasks, function (_, t) {
            const cls = t.status === 'completed' ? ' completed' : '';
            const dueDate = t.due_date
                ? new Date(t.due_date).toLocaleString('ru-RU')
                : '—';
            const created = t.created_at
                ? new Date(t.created_at).toLocaleString('ru-RU')
                : '—';

            $list.append(`
                <div class="task-card${cls}" data-id="${t.id}" data-priority="${t.priority}">
                    <div class="task-info">
                        <h3>${escHtml(t.title)}</h3>
                        ${t.description ? `<p class="description">${escHtml(t.description)}</p>` : ''}
                        <div class="meta">
                            <span class="badge badge-${t.status}">${statusLabels[t.status] || t.status}</span>
                            <span class="badge badge-${t.priority}">${priorityLabels[t.priority] || t.priority}</span>
                            <span class="separator"></span>
                            <span>Срок: ${dueDate}</span>
                            <span class="separator"></span>
                            <span>Создано: ${created}</span>
                            ${t.category ? `<span class="separator"></span><span>${escHtml(t.category)}</span>` : ''}
                        </div>
                    </div>
                    <div class="task-actions">
                        <button class="btn-edit" data-id="${t.id}">Ред.</button>
                        <button class="btn-delete" data-id="${t.id}">Удал.</button>
                    </div>
                </div>
            `);
        });
    }

    // ── Render pagination ───────────────────────────────────────
    function renderPagination(p) {
        const $pag = $('#pagination');
        $pag.empty();

        if (!p || p.total_pages <= 1) return;

        for (let i = 1; i <= p.total_pages; i++) {
            const active = i === p.page ? ' active' : '';
            $pag.append(`<button class="page-btn${active}" data-page="${i}">${i}</button>`);
        }

        $pag.append(`<span class="page-info">Стр. ${p.page} из ${p.total_pages} &middot; ${p.total} задач</span>`);
    }

    // ── Form submit (create / update) ───────────────────────────
    $('#task-form').on('submit', function (e) {
        e.preventDefault();

        const id   = $('#task-id').val();
        const data = {
            title:       $('#title').val().trim(),
            description: $('#description').val().trim(),
            due_date:    $('#due_date').val() || null,
            priority:    $('#priority').val(),
            status:      $('#status').val(),
            category:    $('#category').val().trim()
        };

        if (!data.title) {
            showMessage('Название обязательно', 'error');
            return;
        }

        const url  = id ? `${API}/${id}` : API;
        const type = id ? 'PUT' : 'POST';

        $.ajax({
            url: url,
            type: type,
            contentType: 'application/json',
            data: JSON.stringify(data),
            success: function (res) {
                if (res.error) {
                    showMessage(res.messages ? res.messages.join(', ') : 'Ошибка', 'error');
                    return;
                }
                showMessage(id ? 'Задача обновлена' : 'Задача создана', 'success');
                resetForm();
                loadTasks(currentPage);
            },
            error: function () {
                showMessage('Ошибка сервера', 'error');
            }
        });
    });

    // ── Edit button ─────────────────────────────────────────────
    $(document).on('click', '.btn-edit', function () {
        const id = $(this).data('id');

        $.getJSON(`${API}/${id}`, function (t) {
            $('#task-id').val(t.id);
            $('#title').val(t.title);
            $('#description').val(t.description);
            $('#due_date').val(t.due_date ? t.due_date.slice(0, 16) : '');
            $('#priority').val(t.priority);
            $('#status').val(t.status);
            $('#category').val(t.category);

            $('#form-title').text('Редактировать задачу');
            $('#btn-submit').text('Сохранить');
            $('#btn-cancel').removeClass('hidden');

            $('html, body').animate({ scrollTop: 0 }, 300);
        });
    });

    // ── Delete button ───────────────────────────────────────────
    $(document).on('click', '.btn-delete', function () {
        const id = $(this).data('id');

        if (!confirm('Удалить задачу?')) return;

        $.ajax({
            url: `${API}/${id}`,
            type: 'DELETE',
            success: function (res) {
                if (res.error) {
                    showMessage(res.messages ? res.messages.join(', ') : 'Ошибка', 'error');
                    return;
                }
                showMessage('Задача удалена', 'success');
                loadTasks(currentPage);
            },
            error: function () {
                showMessage('Ошибка сервера', 'error');
            }
        });
    });

    // ── Cancel edit ─────────────────────────────────────────────
    $('#btn-cancel').on('click', resetForm);

    function resetForm() {
        $('#task-form')[0].reset();
        $('#task-id').val('');
        $('#form-title').text('Новая задача');
        $('#btn-submit').text('Создать');
        $('#btn-cancel').addClass('hidden');
    }

    // ── Filters ─────────────────────────────────────────────────
    let searchTimer;
    $('#search').on('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () { loadTasks(1); }, 300);
    });

    $('#sort, #per-page').on('change', function () { loadTasks(1); });

    $(document).on('click', '.page-btn', function () {
        loadTasks($(this).data('page'));
    });

    // ── Helpers ─────────────────────────────────────────────────
    function showMessage(text, type) {
        const $m = $('#message');
        $m.removeClass('success error').addClass(type).text(text).removeClass('hidden');
        setTimeout(function () { $m.addClass('hidden'); }, 3000);
    }

    function escHtml(s) {
        const div = document.createElement('div');
        div.textContent = s || '';
        return div.innerHTML;
    }

    // ── Init ────────────────────────────────────────────────────
    loadTasks(1);
});
