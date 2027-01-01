@props([
    'tenant',
    'isPreview' => false,
])

<div
    x-show="sheet === 'games'"
    x-cloak
    role="dialog"
    aria-modal="true"
    aria-label="Customer Mini Games"
    @click.self="closeSheet()"
    class="{{ $isPreview ? 'absolute inset-0 z-30' : 'fixed inset-0 z-50' }} flex items-end justify-center bg-black/45 backdrop-blur-[2px] sm:items-center sm:p-4"
>
    <div
        x-data="{
            loaded: false,
            loading: false,
            loadErr: '',
            g: null,
            async ensureLoaded() {
                if (this.loaded || this.loading) return;
                this.loading = true;
                this.loadErr = '';
                try {
                    const factory = window.loadTapLoopGames ? await window.loadTapLoopGames() : null;
                    if (factory) {
                        this.g = factory();
                        this.g.initAll();
                        this.loaded = true;
                    } else {
                        this.loadErr = 'Games module unavailable.';
                    }
                } catch (e) {
                    this.loadErr = 'Could not load games. Please retry.';
                } finally {
                    this.loading = false;
                    this.$nextTick(() => window.refreshLucideIcons && window.refreshLucideIcons());
                }
            }
        }"
        x-init="if (sheet === 'games') ensureLoaded()"
        x-effect="if (sheet === 'games') ensureLoaded()"
        class="tl-sheet-enter tl-safe-bottom relative max-h-[92dvh] w-full max-w-[430px] overflow-y-auto rounded-t-[24px] bg-[#F5F4F0] shadow-2xl sm:rounded-[22px]"
    >
        <div class="sticky top-0 z-10 flex items-center justify-between border-b border-black/[0.06] bg-[#F5F4F0]/95 px-5 pb-3 pt-2.5 backdrop-blur">
            <div class="flex items-center gap-2">
                <span class="flex h-7 w-7 items-center justify-center rounded-full bg-[#123C32] text-white">
                    <i data-lucide="gamepad-2" class="h-3.5 w-3.5"></i>
                </span>
                <div>
                    <h2 class="text-[15px] font-semibold text-[#171717]">Guest Lounge Games</h2>
                    <p class="text-[11px] text-[#666B66]">{{ $tenant->name }} &middot; Just for fun</p>
                </div>
            </div>
            <div class="flex items-center gap-1.5">
                <button
                    x-show="loaded && g"
                    type="button"
                    @click="g.soundEnabled = !g.soundEnabled"
                    class="flex h-8 w-8 items-center justify-center rounded-full bg-white text-[#171717] shadow-2xs ring-1 ring-black/[0.06]"
                    :aria-label="g && g.soundEnabled ? 'Mute sound effects' : 'Enable sound effects'"
                >
                    <i :data-lucide="(g && g.soundEnabled) ? 'volume-2' : 'volume-x'" class="h-3.5 w-3.5"></i>
                </button>
                <button type="button" @click="closeSheet()" class="flex h-8 w-8 items-center justify-center rounded-full bg-white text-[#171717] shadow-2xs ring-1 ring-black/[0.06]" aria-label="Close games">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>
        </div>

        <div class="p-4 space-y-4">
            <div x-show="loading" class="rounded-[18px] border border-black/[0.06] bg-white p-8 text-center">
                <div class="mx-auto h-7 w-7 animate-spin rounded-full border-2 border-[#123C32] border-t-transparent"></div>
                <p class="mt-2.5 text-[12.5px] font-medium text-[#666B66]">Loading mini games...</p>
            </div>

            <div x-show="loadErr" x-cloak class="rounded-[16px] border border-rose-200 bg-rose-50 p-4 text-center text-[12.5px] text-rose-700" x-text="loadErr"></div>

            <template x-if="loaded && g">
                <div class="space-y-4">
                    {{-- 5-Game Switcher --}}
                    <div class="tl-no-scrollbar flex items-center gap-1 overflow-x-auto rounded-[14px] border border-black/[0.06] bg-white p-1">
                        <button type="button" @click="g.activeGame = 'tictactoe'" :class="g.activeGame === 'tictactoe' ? 'bg-[#123C32] text-white' : 'text-[#525853] hover:bg-[#F5F4F0]'" class="flex-1 shrink-0 whitespace-nowrap rounded-[9px] px-2.5 py-2 text-[11px] font-semibold transition">Tic-Tac-Toe</button>
                        <button type="button" @click="g.activeGame = 'sudoku'" :class="g.activeGame === 'sudoku' ? 'bg-[#123C32] text-white' : 'text-[#525853] hover:bg-[#F5F4F0]'" class="flex-1 shrink-0 whitespace-nowrap rounded-[9px] px-2.5 py-2 text-[11px] font-semibold transition">Sudoku</button>
                        <button type="button" @click="g.activeGame = 'memory'" :class="g.activeGame === 'memory' ? 'bg-[#123C32] text-white' : 'text-[#525853] hover:bg-[#F5F4F0]'" class="flex-1 shrink-0 whitespace-nowrap rounded-[9px] px-2.5 py-2 text-[11px] font-semibold transition">Memory</button>
                        <button type="button" @click="g.activeGame = 'word'" :class="g.activeGame === 'word' ? 'bg-[#123C32] text-white' : 'text-[#525853] hover:bg-[#F5F4F0]'" class="flex-1 shrink-0 whitespace-nowrap rounded-[9px] px-2.5 py-2 text-[11px] font-semibold transition">Word</button>
                        <button type="button" @click="g.activeGame = '2048'" :class="g.activeGame === '2048' ? 'bg-[#123C32] text-white' : 'text-[#525853] hover:bg-[#F5F4F0]'" class="flex-1 shrink-0 whitespace-nowrap rounded-[9px] px-2.5 py-2 text-[11px] font-semibold transition">2048</button>
                    </div>

                    {{-- Game 0: Premium Tic-Tac-Toe --}}
                    <div x-show="g.activeGame === 'tictactoe'" class="rounded-[18px] border border-black/[0.06] bg-white p-4 space-y-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="inline-flex rounded-[10px] bg-[#F5F4F0] p-0.5 text-[11.5px] font-semibold">
                                <button type="button" @click="g.setTttMode('computer')" :class="g.tttMode === 'computer' ? 'bg-white text-[#123C32] shadow-2xs' : 'text-[#666B66]'" class="rounded-[8px] px-2.5 py-1 transition">vs Computer</button>
                                <button type="button" @click="g.setTttMode('two_player')" :class="g.tttMode === 'two_player' ? 'bg-white text-[#123C32] shadow-2xs' : 'text-[#666B66]'" class="rounded-[8px] px-2.5 py-1 transition">2 Players</button>
                            </div>

                            <div x-show="g.tttMode === 'computer'" class="inline-flex rounded-[10px] bg-[#F5F4F0] p-0.5 text-[11px] font-semibold">
                                <button type="button" @click="g.setTttDifficulty('easy')" :class="g.tttDifficulty === 'easy' ? 'bg-white text-[#171717] shadow-2xs' : 'text-[#666B66]'" class="rounded-[7px] px-2 py-1 transition">Easy</button>
                                <button type="button" @click="g.setTttDifficulty('medium')" :class="g.tttDifficulty === 'medium' ? 'bg-white text-[#171717] shadow-2xs' : 'text-[#666B66]'" class="rounded-[7px] px-2 py-1 transition">Medium</button>
                                <button type="button" @click="g.setTttDifficulty('hard')" :class="g.tttDifficulty === 'hard' ? 'bg-white text-[#171717] shadow-2xs' : 'text-[#666B66]'" class="rounded-[7px] px-2 py-1 transition">Hard</button>
                            </div>
                        </div>

                        {{-- Scoreboard --}}
                        <div class="grid grid-cols-3 gap-2 text-center">
                            <div class="rounded-[11px] bg-[#F5F4F0] px-2 py-2">
                                <span class="block text-[10px] font-semibold uppercase tracking-wider text-[#666B66]" x-text="g.tttMode === 'computer' ? 'You (X)' : 'Player X'"></span>
                                <span class="font-mono text-[16px] font-bold text-[#123C32]" x-text="g.tttScores.x"></span>
                            </div>
                            <div class="rounded-[11px] bg-[#F5F4F0] px-2 py-2">
                                <span class="block text-[10px] font-semibold uppercase tracking-wider text-[#666B66]">Draws</span>
                                <span class="font-mono text-[16px] font-bold text-[#525853]" x-text="g.tttScores.draws"></span>
                            </div>
                            <div class="rounded-[11px] bg-[#F5F4F0] px-2 py-2">
                                <span class="block text-[10px] font-semibold uppercase tracking-wider text-[#666B66]" x-text="g.tttMode === 'computer' ? 'CPU (O)' : 'Player O'"></span>
                                <span class="font-mono text-[16px] font-bold text-[#B66A4B]" x-text="g.tttScores.o"></span>
                            </div>
                        </div>

                        {{-- 3x3 Board --}}
                        <div class="mx-auto grid max-w-[246px] grid-cols-3 gap-2 rounded-[16px] bg-[#ECEAE4] p-2.5">
                            <template x-for="(cell, idx) in g.tttBoard" :key="idx">
                                <button
                                    type="button"
                                    @click="g.playTttCell(idx)"
                                    :disabled="Boolean(cell) || Boolean(g.tttWinner) || g.tttThinking"
                                    :class="{
                                        'bg-[#123C32] text-white ring-2 ring-[#C58A43]': g.tttWinLine.includes(idx),
                                        'bg-white text-[#123C32]': !g.tttWinLine.includes(idx) && cell === 'X',
                                        'bg-white text-[#B66A4B]': !g.tttWinLine.includes(idx) && cell === 'O',
                                        'bg-white hover:bg-[#FAF9F6]': !cell
                                    }"
                                    class="flex h-[70px] items-center justify-center rounded-[12px] text-[28px] font-extrabold shadow-2xs transition active:scale-[0.95]"
                                >
                                    <span x-text="cell" class="transition-transform duration-150"></span>
                                </button>
                            </template>
                        </div>

                        {{-- Status & Controls --}}
                        <div class="flex items-center justify-between gap-2 border-t border-black/[0.06] pt-3">
                            <p class="text-[12.5px] font-semibold" :class="g.tttWinner ? 'text-[#123C32]' : 'text-[#666B66]'">
                                <span x-show="!g.tttWinner && !g.tttThinking" x-text="(g.tttMode === 'two_player' ? ('Turn: Player ' + g.tttTurn) : (g.tttTurn === 'X' ? 'Your turn (X)' : 'Computer move...'))"></span>
                                <span x-show="g.tttThinking">Computer thinking...</span>
                                <span x-show="g.tttWinner === 'draw'">Draw round! Well played.</span>
                                <span x-show="g.tttWinner === 'X'" x-text="g.tttMode === 'computer' ? 'You win this round!' : 'Player X wins!'"></span>
                                <span x-show="g.tttWinner === 'O'" x-text="g.tttMode === 'computer' ? 'Computer wins this round.' : 'Player O wins!'"></span>
                            </p>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="g.nextTttRound()" class="rounded-[10px] bg-[#123C32] px-3.5 py-1.5 text-[12px] font-semibold text-white">
                                    <span x-text="g.tttWinner ? 'Play Again' : 'Restart'"></span>
                                </button>
                                <button type="button" @click="g.resetTttAll()" class="rounded-[10px] border border-black/[0.08] px-2.5 py-1.5 text-[11.5px] font-medium text-[#666B66]">
                                    Reset Score
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Game 1: Mini 4x4 Sudoku --}}
                    <div x-show="g.activeGame === 'sudoku'" class="rounded-[18px] border border-black/[0.06] bg-white p-4 space-y-3.5">
                        <div class="flex items-center justify-between">
                            <p class="text-[12.5px] text-[#666B66]">Fill 1–4 without repeats in any row or column.</p>
                            <button type="button" @click="g.resetSudoku()" class="text-[12px] font-semibold text-[#123C32] hover:underline">Reset</button>
                        </div>

                        <div class="mx-auto grid max-w-[240px] grid-cols-4 gap-1.5 rounded-[14px] bg-[#ECEAE4] p-2">
                            <template x-for="(row, r) in g.sudokuGrid" :key="r">
                                <template x-for="(cell, c) in row" :key="r + '-' + c">
                                    <button
                                        type="button"
                                        @click="g.selectCell(r, c)"
                                        :class="{
                                            'bg-[#E4EAE7] font-bold text-[#123C32]': g.sudokuGiven[r][c],
                                            'bg-[#123C32] text-white ring-2 ring-[#167554]': !g.sudokuGiven[r][c] && g.sudokuSelected && g.sudokuSelected.r === r && g.sudokuSelected.c === c,
                                            'bg-white text-[#171717]': !g.sudokuGiven[r][c] && !(g.sudokuSelected && g.sudokuSelected.r === r && g.sudokuSelected.c === c)
                                        }"
                                        class="flex h-12 items-center justify-center rounded-[8px] font-mono text-[18px] font-semibold transition"
                                        x-text="cell === 0 ? '' : cell"
                                    ></button>
                                </template>
                            </template>
                        </div>

                        <div class="flex items-center justify-center gap-2">
                            <template x-for="digit in [1,2,3,4]" :key="digit">
                                <button type="button" @click="g.setSudokuDigit(digit)" class="flex h-10 w-12 items-center justify-center rounded-[10px] border border-black/[0.08] bg-[#F5F4F0] font-mono text-[15px] font-bold text-[#171717] hover:bg-[#E4EAE7]" x-text="digit"></button>
                            </template>
                            <button type="button" @click="g.setSudokuDigit(0)" class="flex h-10 px-3 items-center justify-center rounded-[10px] border border-black/[0.08] bg-white text-[12px] font-semibold text-[#666B66]">Clear</button>
                        </div>

                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[12px] font-medium" :class="g.sudokuStatus.startsWith('Solved') ? 'text-[#167554]' : 'text-[#666B66]'" x-text="g.sudokuStatus"></p>
                            <button type="button" @click="g.checkSudoku()" class="rounded-[10px] bg-[#123C32] px-4 py-2 text-[12.5px] font-semibold text-white">Check</button>
                        </div>
                    </div>

                    {{-- Game 2: Memory Pair Match --}}
                    <div x-show="g.activeGame === 'memory'" class="rounded-[18px] border border-black/[0.06] bg-white p-4 space-y-3.5">
                        <div class="flex items-center justify-between">
                            <span class="text-[12.5px] font-medium text-[#666B66]">Moves: <strong class="font-mono text-[#171717]" x-text="g.memoryMoves"></strong></span>
                            <button type="button" @click="g.initMemory()" class="text-[12px] font-semibold text-[#123C32] hover:underline">New Board</button>
                        </div>

                        <div class="grid grid-cols-3 gap-2">
                            <template x-for="(card, idx) in g.memoryCards" :key="card.id">
                                <button
                                    type="button"
                                    @click="g.flipMemory(idx)"
                                    :class="card.matched ? 'border-[#167554]/40 bg-[#E4EAE7] text-[#123C32]' : (card.open ? 'border-[#123C32] bg-white text-[#171717]' : 'border-black/[0.06] bg-[#123C32] text-white')"
                                    class="flex h-16 items-center justify-center rounded-[12px] border text-[12px] font-semibold transition active:scale-[0.97]"
                                >
                                    <span x-text="(card.open || card.matched) ? card.label : '?'"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    {{-- Game 3: Word Scramble --}}
                    <div x-show="g.activeGame === 'word'" class="rounded-[18px] border border-black/[0.06] bg-white p-4 space-y-3.5">
                        <div class="flex items-center justify-between">
                            <span class="text-[12.5px] font-medium text-[#666B66]">Score: <strong class="font-mono text-[#171717]" x-text="g.wordScore"></strong></span>
                            <button type="button" @click="g.nextWord()" class="text-[12px] font-semibold text-[#123C32] hover:underline">Skip Word</button>
                        </div>
                        <div class="rounded-[14px] bg-[#F5F4F0] p-4 text-center">
                            <p class="font-mono text-[22px] font-bold tracking-[0.22em] text-[#123C32]" x-text="g.scrambledWord()"></p>
                            <p class="mt-1.5 text-[12px] text-[#666B66]" x-text="'Hint: ' + g.words[g.wordIndex].hint"></p>
                        </div>
                        <div class="flex gap-2">
                            <input
                                type="text"
                                x-model="g.wordInput"
                                @keydown.enter.prevent="g.checkWord()"
                                placeholder="Type unscrambled word..."
                                class="flex-1 rounded-[10px] border border-black/[0.08] bg-[#F5F4F0]/60 px-3 py-2 text-[13.5px] uppercase outline-none focus:border-[#123C32]"
                            >
                            <button type="button" @click="g.checkWord()" class="rounded-[10px] bg-[#123C32] px-4 py-2 text-[13px] font-semibold text-white">Check</button>
                        </div>
                        <p x-show="g.wordFeedback" class="text-[12px] font-medium" :class="g.wordFeedback.startsWith('Correct') ? 'text-[#167554]' : 'text-[#9E6829]'" x-text="g.wordFeedback"></p>
                    </div>

                    {{-- Game 4: Number 2048 --}}
                    <div x-show="g.activeGame === '2048'" class="rounded-[18px] border border-black/[0.06] bg-white p-4 space-y-3.5">
                        <div class="flex items-center justify-between">
                            <span class="text-[12.5px] font-medium text-[#666B66]">Score: <strong class="font-mono text-[#171717]" x-text="g.score2048"></strong></span>
                            <button type="button" @click="g.init2048()" class="text-[12px] font-semibold text-[#123C32] hover:underline">Restart</button>
                        </div>

                        <div class="mx-auto grid max-w-[244px] grid-cols-4 gap-1.5 rounded-[14px] bg-[#DCDAD2] p-2">
                            <template x-for="(val, i) in g.board2048" :key="i">
                                <div
                                    :class="{
                                        'bg-[#ECEAE4] text-transparent': val === 0,
                                        'bg-white text-[#171717]': val === 2 || val === 4,
                                        'bg-[#E4EAE7] text-[#123C32]': val === 8 || val === 16,
                                        'bg-[#167554] text-white': val === 32 || val === 64,
                                        'bg-[#123C32] text-white': val >= 128
                                    }"
                                    class="flex h-12 items-center justify-center rounded-[8px] font-mono text-[15px] font-bold"
                                    x-text="val === 0 ? '' : val"
                                ></div>
                            </template>
                        </div>

                        <div class="mx-auto grid max-w-[180px] grid-cols-3 gap-1.5">
                            <div></div>
                            <button type="button" @click="g.move2048('up')" class="flex h-9 items-center justify-center rounded-[10px] border border-black/[0.08] bg-[#F5F4F0] text-[#171717]" aria-label="Move up"><i data-lucide="arrow-up" class="h-4 w-4"></i></button>
                            <div></div>
                            <button type="button" @click="g.move2048('left')" class="flex h-9 items-center justify-center rounded-[10px] border border-black/[0.08] bg-[#F5F4F0] text-[#171717]" aria-label="Move left"><i data-lucide="arrow-left" class="h-4 w-4"></i></button>
                            <button type="button" @click="g.move2048('down')" class="flex h-9 items-center justify-center rounded-[10px] border border-black/[0.08] bg-[#F5F4F0] text-[#171717]" aria-label="Move down"><i data-lucide="arrow-down" class="h-4 w-4"></i></button>
                            <button type="button" @click="g.move2048('right')" class="flex h-9 items-center justify-center rounded-[10px] border border-black/[0.08] bg-[#F5F4F0] text-[#171717]" aria-label="Move right"><i data-lucide="arrow-right" class="h-4 w-4"></i></button>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>
