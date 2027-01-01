export function createTapLoopGamesState() {
    return {
        activeGame: 'tictactoe',
        soundEnabled: true,
        playTone(kind) {
            if (!this.soundEnabled) return;
            try {
                const Ctx = window.AudioContext || window.webkitAudioContext;
                if (!Ctx) return;
                if (!this._audioCtx) this._audioCtx = new Ctx();
                const ctx = this._audioCtx;
                if (ctx.state === 'suspended') ctx.resume();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.connect(gain);
                gain.connect(ctx.destination);
                const now = ctx.currentTime;
                if (kind === 'win') {
                    osc.type = 'triangle';
                    osc.frequency.setValueAtTime(523.25, now);
                    osc.frequency.setValueAtTime(659.25, now + 0.08);
                    osc.frequency.setValueAtTime(783.99, now + 0.16);
                    gain.gain.setValueAtTime(0.08, now);
                    gain.gain.exponentialRampToValueAtTime(0.001, now + 0.34);
                    osc.start(now);
                    osc.stop(now + 0.35);
                } else if (kind === 'draw') {
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(340, now);
                    osc.frequency.setValueAtTime(290, now + 0.1);
                    gain.gain.setValueAtTime(0.05, now);
                    gain.gain.exponentialRampToValueAtTime(0.001, now + 0.22);
                    osc.start(now);
                    osc.stop(now + 0.23);
                } else {
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(kind === 'o' ? 420 : 540, now);
                    gain.gain.setValueAtTime(0.04, now);
                    gain.gain.exponentialRampToValueAtTime(0.001, now + 0.08);
                    osc.start(now);
                    osc.stop(now + 0.09);
                }
            } catch {}
        },

        // 0. Premium Tic-Tac-Toe (vs Computer with Easy/Medium/Hard AI + 2-Player Local)
        tttMode: 'computer', // computer | two_player
        tttDifficulty: 'medium', // easy | medium | hard
        tttBoard: Array(9).fill(''),
        tttTurn: 'X',
        tttWinner: null, // 'X' | 'O' | 'draw' | null
        tttWinLine: [],
        tttThinking: false,
        tttScores: { x: 0, o: 0, draws: 0 },
        tttWinPatterns: [
            [0, 1, 2], [3, 4, 5], [6, 7, 8],
            [0, 3, 6], [1, 4, 7], [2, 5, 8],
            [0, 4, 8], [2, 4, 6],
        ],
        checkTttWinner(board) {
            for (const [a, b, c] of this.tttWinPatterns) {
                if (board[a] && board[a] === board[b] && board[a] === board[c]) {
                    return { winner: board[a], line: [a, b, c] };
                }
            }
            if (board.every((cell) => cell !== '')) {
                return { winner: 'draw', line: [] };
            }
            return null;
        },
        setTttMode(mode) {
            this.tttMode = mode;
            this.tttScores = { x: 0, o: 0, draws: 0 };
            this.nextTttRound();
        },
        setTttDifficulty(diff) {
            this.tttDifficulty = diff;
            this.nextTttRound();
        },
        nextTttRound() {
            this.tttBoard = Array(9).fill('');
            this.tttTurn = 'X';
            this.tttWinner = null;
            this.tttWinLine = [];
            this.tttThinking = false;
        },
        resetTttAll() {
            this.tttScores = { x: 0, o: 0, draws: 0 };
            this.nextTttRound();
        },
        playTttCell(idx) {
            if (this.tttThinking || this.tttWinner || this.tttBoard[idx] !== '') return;
            const mark = this.tttTurn;
            this.tttBoard[idx] = mark;
            this.tttBoard = [...this.tttBoard];
            this.playTone(mark === 'X' ? 'x' : 'o');

            const res = this.checkTttWinner(this.tttBoard);
            if (res) {
                this.finishTttRound(res);
                return;
            }

            if (this.tttMode === 'two_player') {
                this.tttTurn = mark === 'X' ? 'O' : 'X';
                return;
            }

            this.tttTurn = 'O';
            this.tttThinking = true;
            setTimeout(() => {
                if (this.tttWinner) {
                    this.tttThinking = false;
                    return;
                }
                const aiIdx = this.pickAiMove([...this.tttBoard]);
                if (aiIdx !== -1) {
                    this.tttBoard[aiIdx] = 'O';
                    this.tttBoard = [...this.tttBoard];
                    this.playTone('o');
                    const after = this.checkTttWinner(this.tttBoard);
                    if (after) {
                        this.finishTttRound(after);
                        this.tttThinking = false;
                        return;
                    }
                }
                this.tttTurn = 'X';
                this.tttThinking = false;
            }, 240);
        },
        finishTttRound(res) {
            this.tttWinner = res.winner;
            this.tttWinLine = res.line;
            if (res.winner === 'X') {
                this.tttScores.x++;
                this.playTone('win');
            } else if (res.winner === 'O') {
                this.tttScores.o++;
                this.playTone(this.tttMode === 'computer' ? 'draw' : 'win');
            } else {
                this.tttScores.draws++;
                this.playTone('draw');
            }
        },
        pickAiMove(board) {
            const empty = [];
            board.forEach((v, i) => { if (v === '') empty.push(i); });
            if (!empty.length) return -1;

            if (this.tttDifficulty === 'easy') {
                return empty[Math.floor(Math.random() * empty.length)];
            }

            if (this.tttDifficulty === 'medium') {
                // Take immediate win or block immediate loss, otherwise bias center/corners
                for (const i of empty) {
                    board[i] = 'O';
                    if (this.checkTttWinner(board)?.winner === 'O') { board[i] = ''; return i; }
                    board[i] = '';
                }
                for (const i of empty) {
                    board[i] = 'X';
                    if (this.checkTttWinner(board)?.winner === 'X') { board[i] = ''; return i; }
                    board[i] = '';
                }
                if (Math.random() < 0.35) return empty[Math.floor(Math.random() * empty.length)];
                if (board[4] === '') return 4;
                const corners = [0, 2, 6, 8].filter((c) => board[c] === '');
                if (corners.length) return corners[Math.floor(Math.random() * corners.length)];
                return empty[Math.floor(Math.random() * empty.length)];
            }

            // Hard: Optimal Minimax with depth scoring
            let bestScore = -Infinity;
            let bestMove = empty[0];
            for (const i of empty) {
                board[i] = 'O';
                const score = this.minimax(board, 0, false);
                board[i] = '';
                if (score > bestScore) {
                    bestScore = score;
                    bestMove = i;
                }
            }
            return bestMove;
        },
        minimax(board, depth, isMaximizing) {
            const outcome = this.checkTttWinner(board);
            if (outcome) {
                if (outcome.winner === 'O') return 10 - depth;
                if (outcome.winner === 'X') return depth - 10;
                return 0;
            }
            if (isMaximizing) {
                let best = -Infinity;
                for (let i = 0; i < 9; i++) {
                    if (board[i] === '') {
                        board[i] = 'O';
                        best = Math.max(best, this.minimax(board, depth + 1, false));
                        board[i] = '';
                    }
                }
                return best;
            }
            let best = Infinity;
            for (let i = 0; i < 9; i++) {
                if (board[i] === '') {
                    board[i] = 'X';
                    best = Math.min(best, this.minimax(board, depth + 1, true));
                    board[i] = '';
                }
            }
            return best;
        },

        // 1. Mini 4x4 Sudoku
        sudokuSolution: [
            [1, 2, 3, 4],
            [3, 4, 1, 2],
            [2, 1, 4, 3],
            [4, 3, 2, 1],
        ],
        sudokuGiven: [
            [true, false, true, false],
            [false, true, false, false],
            [false, false, true, false],
            [false, true, false, true],
        ],
        sudokuGrid: [
            [1, 0, 3, 0],
            [0, 4, 0, 0],
            [0, 0, 4, 0],
            [0, 3, 0, 1],
        ],
        sudokuSelected: null,
        sudokuStatus: '',
        selectCell(r, c) {
            if (this.sudokuGiven[r][c]) return;
            this.sudokuSelected = { r, c };
            this.sudokuStatus = '';
        },
        setSudokuDigit(n) {
            if (!this.sudokuSelected) return;
            const { r, c } = this.sudokuSelected;
            this.sudokuGrid[r][c] = n;
            this.sudokuGrid = this.sudokuGrid.map((row) => [...row]);
            this.sudokuStatus = '';
            this.playTone('x');
        },
        checkSudoku() {
            for (let r = 0; r < 4; r++) {
                for (let c = 0; c < 4; c++) {
                    if (this.sudokuGrid[r][c] !== this.sudokuSolution[r][c]) {
                        this.sudokuStatus = 'Keep going — some numbers still need tuning.';
                        this.playTone('draw');
                        return;
                    }
                }
            }
            this.sudokuStatus = 'Solved! Nicely done.';
            this.playTone('win');
        },
        resetSudoku() {
            this.sudokuGrid = [
                [1, 0, 3, 0],
                [0, 4, 0, 0],
                [0, 0, 4, 0],
                [0, 3, 0, 1],
            ];
            this.sudokuSelected = null;
            this.sudokuStatus = '';
        },

        // 2. Memory Match
        memoryIcons: ['Coffee', 'Cupcake', 'Croissant', 'Matcha', 'Tea', 'Cookie'],
        memoryCards: [],
        flippedIndices: [],
        memoryMoves: 0,
        memoryLock: false,
        initMemory() {
            const deck = [...this.memoryIcons, ...this.memoryIcons]
                .map((label, idx) => ({ id: idx, label, matched: false, open: false }))
                .sort(() => Math.random() - 0.5);
            this.memoryCards = deck;
            this.flippedIndices = [];
            this.memoryMoves = 0;
            this.memoryLock = false;
        },
        flipMemory(idx) {
            if (this.memoryLock) return;
            const card = this.memoryCards[idx];
            if (!card || card.open || card.matched) return;
            card.open = true;
            this.playTone('x');
            this.flippedIndices.push(idx);
            if (this.flippedIndices.length === 2) {
                this.memoryMoves++;
                const [a, b] = this.flippedIndices;
                if (this.memoryCards[a].label === this.memoryCards[b].label) {
                    this.memoryCards[a].matched = true;
                    this.memoryCards[b].matched = true;
                    this.flippedIndices = [];
                    this.playTone('win');
                } else {
                    this.memoryLock = true;
                    setTimeout(() => {
                        if (this.memoryCards[a]) this.memoryCards[a].open = false;
                        if (this.memoryCards[b]) this.memoryCards[b].open = false;
                        this.flippedIndices = [];
                        this.memoryLock = false;
                    }, 600);
                }
            }
        },

        // 3. Word Scramble
        words: [
            { word: 'ESPRESSO', hint: 'Concentrated dark coffee shot' },
            { word: 'CROISSANT', hint: 'Flaky French bakery pastry' },
            { word: 'CARDAMOM', hint: 'Fragrant masala chai spice' },
            { word: 'TIRAMISU', hint: 'Classic Italian coffee dessert' },
            { word: 'PISTACHIO', hint: 'Rich green nut topping' },
        ],
        wordIndex: 0,
        wordInput: '',
        wordFeedback: '',
        wordScore: 0,
        scrambledWord() {
            const src = this.words[this.wordIndex].word.split('');
            return [...src].sort((a, b) => a.localeCompare(b)).join('');
        },
        checkWord() {
            const guess = this.wordInput.trim().toUpperCase();
            if (!guess) return;
            if (guess === this.words[this.wordIndex].word) {
                this.wordScore++;
                this.wordFeedback = 'Correct! +1 point';
                this.playTone('win');
                setTimeout(() => { this.nextWord(); }, 700);
            } else {
                this.wordFeedback = 'Not quite — try rearranging the letters!';
                this.playTone('draw');
            }
        },
        nextWord() {
            this.wordIndex = (this.wordIndex + 1) % this.words.length;
            this.wordInput = '';
            this.wordFeedback = '';
        },

        // 4. Number 2048 Lite
        board2048: Array(16).fill(0),
        score2048: 0,
        init2048() {
            this.board2048 = Array(16).fill(0);
            this.score2048 = 0;
            this.spawnTile();
            this.spawnTile();
        },
        spawnTile() {
            const empty = [];
            this.board2048.forEach((v, i) => { if (v === 0) empty.push(i); });
            if (!empty.length) return;
            const pick = empty[Math.floor(Math.random() * empty.length)];
            this.board2048[pick] = Math.random() < 0.85 ? 2 : 4;
            this.board2048 = [...this.board2048];
        },
        slideLine(line) {
            const nums = line.filter((v) => v !== 0);
            let gained = 0;
            for (let i = 0; i < nums.length - 1; i++) {
                if (nums[i] === nums[i + 1]) {
                    nums[i] *= 2;
                    gained += nums[i];
                    nums.splice(i + 1, 1);
                }
            }
            while (nums.length < 4) nums.push(0);
            return { nums, gained };
        },
        move2048(dir) {
            const next = [...this.board2048];
            let changed = false;
            let totalGain = 0;
            for (let i = 0; i < 4; i++) {
                let indices = [];
                if (dir === 'left') indices = [i * 4, i * 4 + 1, i * 4 + 2, i * 4 + 3];
                if (dir === 'right') indices = [i * 4 + 3, i * 4 + 2, i * 4 + 1, i * 4];
                if (dir === 'up') indices = [i, i + 4, i + 8, i + 12];
                if (dir === 'down') indices = [i + 12, i + 8, i + 4, i];
                const line = indices.map((idx) => next[idx]);
                const { nums, gained } = this.slideLine(line);
                totalGain += gained;
                indices.forEach((idx, pos) => {
                    if (next[idx] !== nums[pos]) changed = true;
                    next[idx] = nums[pos];
                });
            }
            if (changed) {
                this.board2048 = next;
                this.score2048 += totalGain;
                this.playTone('x');
                this.spawnTile();
            }
        },
        initAll() {
            this.initMemory();
            this.init2048();
        },
    };
}
