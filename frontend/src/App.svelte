<script>
	// U 2. vežbi zameniti ovaj URL adresom dobijenom sa Render-a
	const API_URL = 'https://iao-95f4.onrender.com';

	let tasks = $state([]);
	let newTitle = $state('');
	let newAuthor = $state('');
	let loading = $state(true);
	let adding = $state(false);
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

	$effect(() => {
		loadTasks();
	});
</script>

<main class="task-board">
	<header class="board-header">
		<p class="eyebrow">Svelte 5 + PHP</p>
		<h1>Timski Task Board</h1>
		<p class="board-summary">Organizujte timske obaveze na jednom mestu.</p>
		<p class="task-count" aria-live="polite">
			Ukupno zadataka: <strong>{tasks.length}</strong>
		</p>
	</header>

	<form class="task-form" onsubmit={addTask}>
		<input
			type="text"
			bind:value={newTitle}
			placeholder="Unesite novi zadatak..."
			aria-label="Naslov zadatka"
			required
		/>
		<input
			type="text"
			bind:value={newAuthor}
			placeholder="Autor (opciono)"
			aria-label="Autor zadatka"
		/>
		<button type="submit" disabled={adding || !newTitle.trim()}>
			{adding ? 'Dodavanje...' : 'Dodaj zadatak'}
		</button>
	</form>

	{#if errorMsg}
		<p class="error-message" role="alert">{errorMsg}</p>
	{/if}

	{#if loading}
		<p class="list-message">Učitavanje zadataka...</p>
	{:else}
		{#if tasks.length === 0}
			<p class="list-message">Još nema zadataka. Dodajte prvi zadatak iznad.</p>
		{:else}
			<ul class="task-list">
				{#each tasks as task (task.id)}
					<li class:completed={task.done} class="task-item">
						<span class="task-status" aria-label={task.done ? 'Završeno' : 'Na čekanju'}>
							{task.done ? '✓' : '•'}
						</span>
						<div class="task-details">
							<span class="task-title">{task.title}</span>
							<span class="task-author">Autor: {task.author || 'Nepoznat autor'}</span>
						</div>
						<span class="status-label">{task.done ? 'Završeno' : 'U toku'}</span>
					</li>
				{/each}
			</ul>
		{/if}
	{/if}
</main>
