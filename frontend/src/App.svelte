<script>
	const API_URL = 'https://iao-itnz.onrender.com';

	let tasks = $state([]);
	let newTitle = $state('');
	let newAuthor = $state('');
	let loading = $state(true);
	let adding = $state(false);
	let updatingTaskId = $state(null);
	let errorMsg = $state('');

	async function loadTasks() {
		try {
			const res = await fetch(API_URL);
			if (!res.ok) throw new Error('Greška pri učitavanju');
			tasks = await res.json();
		} catch (err) {
			errorMsg = 'Nije moguće povezati se sa PHP API-jem. Proverite da li server radi.';
		} finally {
			loading = false;
		}
	}

	async function addTask(e) {
		e.preventDefault();
		if (!newTitle.trim() || !newAuthor.trim()) return;

		errorMsg = '';
		adding = true;
		try {
			const res = await fetch(API_URL, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ title: newTitle, author: newAuthor })
			});

			if (!res.ok) throw new Error('Greška pri slanju zadatka!');

			const created = await res.json();
			tasks = [...tasks, created];
			newTitle = '';
			newAuthor = '';
		} catch (err) {
			errorMsg = err instanceof Error ? err.message : 'Greška pri slanju zadatka!';
		} finally {
			adding = false;
		}
	}

	async function toggleTaskStatus(task) {
		if (updatingTaskId !== null) return;

		errorMsg = '';
		updatingTaskId = task.id;
		try {
			const res = await fetch(API_URL, {
				method: 'PATCH',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ id: task.id, done: !task.done })
			});

			if (!res.ok) throw new Error('Nije moguće promeniti status zadatka.');

			const updated = await res.json();
			tasks = tasks.map((current) => (current.id === updated.id ? updated : current));
		} catch (err) {
			errorMsg = err instanceof Error ? err.message : 'Greška pri promeni statusa zadatka.';
		} finally {
			updatingTaskId = null;
		}
	}

	async function deleteTask(task) {
		if (updatingTaskId !== null || !task.done) return;
		if (!window.confirm(`Obrisati završeni zadatak „${task.title}“?`)) return;

		errorMsg = '';
		updatingTaskId = task.id;
		try {
			const res = await fetch(API_URL, {
				method: 'DELETE',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ id: task.id })
			});

			if (!res.ok) throw new Error('Nije moguće obrisati zadatak.');

			const deleted = await res.json();
			tasks = tasks.filter((current) => current.id !== deleted.id);
		} catch (err) {
			errorMsg = err instanceof Error ? err.message : 'Greška pri brisanju zadatka.';
		} finally {
			updatingTaskId = null;
		}
	}

	$effect(() => {
		loadTasks();
	});
</script>

<main class="task-board">
	<header class="board-header">
		<p class="eyebrow">BLEACH VIKINZI</p>
		<h1>Timski Task Board</h1>
		<p class="board-summary">Organizujte timske obaveze na jednom mestu.</p>
		<p class="task-count" aria-live="polite">
			Ukupno zadataka: <strong>{tasks.length}</strong>
		</p>
	</header>

	<form class="task-form" onsubmit={addTask}>
		<label class="form-field">
			<span>Naslov zadatka</span>
			<input
				type="text"
				bind:value={newTitle}
				placeholder="Npr. Pripremiti izveštaj"
				required
			/>
		</label>
		<label class="form-field">
			<span>Autor</span>
			<input
				type="text"
				bind:value={newAuthor}
				placeholder="Ime i prezime autora"
				required
			/>
		</label>
		<button type="submit" disabled={adding || !newTitle.trim() || !newAuthor.trim()}>
			{adding ? 'Dodavanje...' : 'Dodaj zadatak'}
		</button>
	</form>

	{#if errorMsg}
		<p class="error-message" role="alert">{errorMsg}</p>
	{/if}

	{#if loading}
		<p class="list-message">Učitavanje zadataka...</p>
	{:else if tasks.length === 0}
		<p class="list-message">Još nema zadataka. Dodajte prvi zadatak iznad.</p>
	{:else}
		<ul class="task-list">
			{#each tasks as task, index (task.id)}
				<li class:completed={task.done} class="task-item">
					<span class="task-status" aria-hidden="true">
						{task.done ? '✓' : '○'}
					</span>
					<div class="task-details">
						<span class="task-title">{task.title}</span>
						<div class="task-meta">
							<span class="task-id">ID #{index + 1}</span>
							<span class="task-author">{task.author || 'Autor nije evidentiran'}</span>
						</div>
					</div>
					<span class="status-label">{task.done ? 'Završeno' : 'U toku'}</span>
					<details class="task-actions">
						<summary aria-label="Opcije za zadatak {task.id}" title="Opcije zadatka">⋮</summary>
						<div class="task-menu">
							<button
								type="button"
								onclick={() => toggleTaskStatus(task)}
								disabled={updatingTaskId !== null}
							>
								{updatingTaskId === task.id
									? 'Čuvanje...'
									: task.done
										? 'Označi kao nezavršeno'
										: 'Označi kao završeno'}
							</button>
							{#if task.done}
								<button
									class="delete-action"
									type="button"
									onclick={() => deleteTask(task)}
									disabled={updatingTaskId !== null}
								>
									{updatingTaskId === task.id ? 'Čuvanje...' : 'Obriši zadatak'}
								</button>
							{/if}
						</div>
					</details>
				</li>
			{/each}
		</ul>
	{/if}
</main>
