<script>
	// U 2. vežbi zameniti ovaj URL adresom dobijenom sa Render-a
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
		if (updatingTaskId !== null) return;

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

<main class="page-shell">
	<section class="task-board" aria-labelledby="board-title">
		<header class="board-header">
			<div class="brand-mark" aria-hidden="true">✓</div>
			<div class="heading-copy">
				<p class="eyebrow">TIMSKA ORGANIZACIJA</p>
				<h1 id="board-title">Task board</h1>
				<p class="subtitle">Sve obaveze tima, pregledno na jednom mestu.</p>
			</div>
			<div class="total-counter" aria-label={`Ukupno zadataka: ${tasks.length}`}>
				<strong>{tasks.length}</strong>
				<span>ukupno zadataka</span>
			</div>
		</header>

		<form class="task-form" onsubmit={addTask}>
			<label class="sr-only" for="new-task">Naziv novog zadatka</label>
			<input
				id="new-task"
				type="text"
				bind:value={newTitle}
				placeholder="Unesite novi zadatak..."
			/>
			<button type="submit"><span aria-hidden="true">+</span> Dodaj zadatak</button>
		</form>

		{#if errorMsg}
			<p class="error-message" role="alert">{errorMsg}</p>
		{/if}

		<section class="task-section" aria-labelledby="task-list-title">
			<div class="section-heading">
				<h2 id="task-list-title">Zadaci</h2>
				{#if !loading}
					<span class="task-count">{tasks.length}</span>
				{/if}
			</div>

			{#if loading}
				<p class="state-message" role="status">Učitavanje zadataka...</p>
			{:else if tasks.length === 0}
				<div class="empty-state">
					<span class="empty-icon" aria-hidden="true">✦</span>
					<p class="empty-title">Još nema zadataka</p>
					<p>Dodajte prvi zadatak i započnite planiranje.</p>
				</div>
			{:else}
				<ul class="task-list">
					{#each tasks as task (task.id)}
						<li class:completed={task.done} class="task-item">
							<span class="task-status" aria-label={task.done ? 'Završeno' : 'Na čekanju'}>
								{task.done ? '✓' : '…'}
							</span>
							<span class="task-title">{task.title}</span>
							<span class="status-label">{task.done ? 'Završeno' : 'Na čekanju'}</span>
						</li>
					{/each}
				</ul>
			{/if}
		</section>
	</section>
</main>

<style>
	:global(*) {
		box-sizing: border-box;
	}

	:global(body) {
		margin: 0;
	}

	.page-shell {
		--ink: #172554;
		--muted: #64748b;
		--line: #e8edf4;
		--accent: #4f46e5;
		min-height: 100vh;
		display: grid;
		place-items: start center;
		padding: clamp(2rem, 8vh, 5.5rem) 1.25rem;
		background:
			radial-gradient(ellipse at 12% 8%, rgb(199 210 254 / 45%), transparent 34rem),
			#f5f7fb;
		color: var(--ink);
		font-family:
			Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
	}

	.task-board {
		width: min(100%, 680px);
		overflow: hidden;
		border: 1px solid rgb(226 232 240 / 85%);
		border-radius: 24px;
		background: #fff;
		box-shadow: 0 24px 70px rgb(30 41 59 / 10%);
	}

	.board-header {
		display: flex;
		align-items: center;
		gap: 1rem;
		padding: 2rem 2rem 1.75rem;
	}

	.brand-mark {
		width: 48px;
		height: 48px;
		flex: 0 0 48px;
		display: grid;
		place-items: center;
		border-radius: 15px;
		background: linear-gradient(145deg, #6366f1, #4338ca);
		box-shadow: 0 8px 18px rgb(79 70 229 / 25%);
		color: #fff;
		font-size: 1.4rem;
		font-weight: 700;
	}

	.heading-copy {
		min-width: 0;
		flex: 1;
	}

	.eyebrow {
		margin: 0 0 0.35rem;
		color: var(--accent);
		font-size: 0.68rem;
		font-weight: 750;
		letter-spacing: 0.12em;
	}

	h1,
	h2,
	p {
		margin-top: 0;
	}

	h1 {
		margin-bottom: 0.25rem;
		font-size: clamp(1.45rem, 4vw, 1.8rem);
		letter-spacing: -0.045em;
	}

	.subtitle {
		margin-bottom: 0;
		color: var(--muted);
		font-size: 0.9rem;
	}

	.total-counter {
		min-width: 104px;
		display: grid;
		justify-items: center;
		gap: 0.15rem;
		padding: 0.7rem 0.85rem;
		border: 1px solid #e0e7ff;
		border-radius: 15px;
		background: #f5f6ff;
		color: #4338ca;
	}

	.total-counter strong {
		font-size: 1.5rem;
		line-height: 1;
	}

	.total-counter span {
		font-size: 0.65rem;
		font-weight: 650;
		white-space: nowrap;
	}

	.task-form {
		display: flex;
		gap: 0.7rem;
		padding: 1.25rem 2rem;
		border-top: 1px solid var(--line);
		border-bottom: 1px solid var(--line);
		background: #fafbfe;
	}

	.task-form input {
		width: 0;
		min-width: 0;
		flex: 1;
		padding: 0.85rem 1rem;
		border: 1px solid #dce3ed;
		border-radius: 11px;
		outline: none;
		background: #fff;
		color: var(--ink);
		font: inherit;
		font-size: 0.9rem;
		transition: border-color 150ms ease, box-shadow 150ms ease;
	}

	.task-form input::placeholder {
		color: #94a3b8;
	}

	.task-form input:focus {
		border-color: #818cf8;
		box-shadow: 0 0 0 3px rgb(99 102 241 / 13%);
	}

	.task-form button {
		display: inline-flex;
		align-items: center;
		justify-content: center;
		gap: 0.4rem;
		padding: 0.8rem 1rem;
		border: 0;
		border-radius: 11px;
		background: var(--accent);
		box-shadow: 0 5px 12px rgb(79 70 229 / 20%);
		color: #fff;
		font: inherit;
		font-size: 0.88rem;
		font-weight: 650;
		white-space: nowrap;
		cursor: pointer;
		transition: background 150ms ease, transform 150ms ease;
	}

	.task-form button:hover {
		transform: translateY(-1px);
		background: #4338ca;
	}

	.task-form button:focus-visible {
		outline: 3px solid #a5b4fc;
		outline-offset: 3px;
	}

	.task-form button span {
		font-size: 1.2rem;
		line-height: 0.8;
	}

	.error-message {
		margin: 1rem 2rem 0;
		padding: 0.75rem 0.9rem;
		border: 1px solid #fecaca;
		border-radius: 10px;
		background: #fef2f2;
		color: #b91c1c;
		font-size: 0.85rem;
	}

	.task-section {
		padding: 1.5rem 2rem 2rem;
	}

	.section-heading {
		display: flex;
		align-items: center;
		justify-content: space-between;
		margin-bottom: 0.85rem;
	}

	h2 {
		margin-bottom: 0;
		font-size: 1rem;
		letter-spacing: -0.02em;
	}

	.task-count {
		min-width: 26px;
		padding: 0.2rem 0.5rem;
		border-radius: 999px;
		background: #f1f5f9;
		color: #475569;
		font-size: 0.75rem;
		font-weight: 700;
		text-align: center;
	}

	.task-list {
		display: grid;
		gap: 0.65rem;
		margin: 0;
		padding: 0;
		list-style: none;
	}

	.task-item {
		display: flex;
		align-items: center;
		gap: 0.8rem;
		min-width: 0;
		padding: 0.9rem 1rem;
		border: 1px solid var(--line);
		border-radius: 13px;
		background: #fff;
		transition: border-color 150ms ease, background 150ms ease;
	}

	.task-item:hover {
		border-color: #c7d2fe;
		background: #fcfcff;
	}

	.task-status {
		width: 25px;
		height: 25px;
		flex: 0 0 25px;
		display: grid;
		place-items: center;
		border: 1px solid #cbd5e1;
		border-radius: 50%;
		color: #94a3b8;
		font-size: 0.8rem;
		font-weight: 700;
	}

	.completed .task-status {
		border-color: #bbf7d0;
		background: #f0fdf4;
		color: #16a34a;
	}

	.task-title {
		min-width: 0;
		flex: 1;
		overflow-wrap: anywhere;
		font-size: 0.9rem;
		font-weight: 550;
	}

	.completed .task-title {
		color: #94a3b8;
		text-decoration: line-through;
	}

	.status-label {
		color: #64748b;
		font-size: 0.72rem;
		white-space: nowrap;
	}

	.completed .status-label {
		color: #16a34a;
	}

	.state-message {
		padding: 1.25rem 0;
		color: var(--muted);
		font-size: 0.9rem;
		text-align: center;
	}

	.empty-state {
		padding: 2.5rem 1rem 2rem;
		border: 1px dashed #dbe3ee;
		border-radius: 15px;
		background: #fafbfe;
		color: var(--muted);
		text-align: center;
	}

	.empty-icon {
		display: inline-grid;
		width: 42px;
		height: 42px;
		place-items: center;
		margin-bottom: 0.8rem;
		border-radius: 13px;
		background: #eef2ff;
		color: var(--accent);
		font-size: 1.25rem;
	}

	.empty-state p {
		margin-bottom: 0;
		font-size: 0.85rem;
	}

	.empty-state .empty-title {
		margin-bottom: 0.35rem;
		color: var(--ink);
		font-size: 0.95rem;
		font-weight: 650;
	}

	.sr-only {
		position: absolute;
		width: 1px;
		height: 1px;
		overflow: hidden;
		clip: rect(0, 0, 0, 0);
		white-space: nowrap;
		clip-path: inset(50%);
	}

	@media (max-width: 560px) {
		.page-shell {
			padding: 1.25rem 0.75rem;
		}

		.task-board {
			border-radius: 18px;
		}

		.board-header {
			gap: 0.75rem;
			padding: 1.4rem 1.1rem;
		}

		.brand-mark {
			width: 40px;
			height: 40px;
			flex-basis: 40px;
			border-radius: 12px;
		}

		.subtitle {
			max-width: 220px;
			font-size: 0.8rem;
		}

		.total-counter {
			min-width: 78px;
			padding: 0.6rem 0.5rem;
		}

		.total-counter span {
			font-size: 0.58rem;
		}

		.task-form {
			gap: 0.5rem;
			padding: 1rem 1.1rem;
		}

		.task-form button {
			padding: 0.75rem;
			font-size: 0.8rem;
		}

		.task-section {
			padding: 1.25rem 1.1rem 1.5rem;
		}

		.status-label {
			display: none;
		}
	}
</style>
