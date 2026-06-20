# Design Document: ApexTrade Laravel PHP Backend

## Introduction

This document outlines the architectural design for the ApexTrade Laravel backend, which provides RESTful API endpoints for a crypto copy trading platform. The design supports real-time market data via WebSocket/Pusher, secure authentication with Laravel Sanctum, comprehensive database modeling, and performance optimization through caching.

## Overview

The ApexTrade backend follows Laravel 10.x conventions with a layered architecture:
- **Controllers**: Handle HTTP requests and responses
- **Services**: Business logic and domain operations
- **Repositories**: Data access abstraction
- **Models**: Eloquent ORM entities with relationships
- **Events/Listeners**: Real-time updates via WebSocket/Pusher
- **Caching**: Redis-based caching for performance

## Laravel Directory Structure

```
app/
├── Console/
│   ├── Commands/
│   │   └── RefreshMarketData.php
│   └── Kernel.php
├── Events/
│   ├── MarketPriceUpdated.php
│   └── PortfolioUpdated.php
├── Exceptions/
│   └── Handler.php
├── Http/
│   ├── Controllers/
│   │   ├── Api/
│   │   │   ├── AuthController.php
│   │   │   ├── TraderController.php
│   │   │   ├── PortfolioController.php
│   │   │   ├── MarketController.php
│   │   │   └── CopyController.php
│   │   └── Controller.php
│   ├── Middleware/
│   │   ├── Authenticate.php
│   │   ├── EnsureJsonRequest.php
│   │   └── VerifyCsrfToken.php
│   ├── Requests/
│   │   ├── Auth/
│   │   │   ├── LoginRequest.php
│   │   │   └── RegisterRequest.php
│   │   ├── Copy/
│   │   │   ├── CreateCopyRequest.php
│   │   │   └── UpdateAllocationRequest.php
│   │   └── Trader/
│   │       └── SearchTradersRequest.php
│   └── Resources/
│       ├── TraderResource.php
│       ├── PortfolioResource.php
│       ├── MarketPairResource.php
│       └── PerformanceHistoryResource.php
├── Models/
│   ├── User.php
│   ├── Trader.php
│   ├── MarketPair.php
│   ├── Portfolio.php
│   └── Copy.php
├── Providers/
│   ├── AppServiceProvider.php
│   ├── AuthServiceProvider.php
│   └── EventServiceProvider.php
└── Services/
    ├── MarketDataService.php
    ├── TraderService.php
    ├── PortfolioService.php
    ├── CopyService.php
    ├── CacheService.php
    └── WebSocketService.php
```
## Database Schema

### Core Tables

#### users
```php
Schema::create('users', function (Blueprint $table) {
    $table->id();
    $table->string('email')->unique();
    $table->string('password');
    $table->string('username')->nullable();
    $table->string('avatar')->nullable();
    $table->text('bio')->nullable();
    $table->timestamp('email_verified_at')->nullable();
    $table->rememberToken();
    $table->timestamps();
});
```

#### traders
```php
Schema::create('traders', function (Blueprint $table) {
    $table->id();
    $table->string('username')->unique();
    $table->string('avatar')->nullable();
    $table->text('bio')->nullable();
    $table->decimal('total_roi', 10, 2)->default(0);
    $table->decimal('roi_30d', 10, 2)->default(0);
    $table->decimal('pnl', 15, 2)->default(0);
    $table->decimal('win_rate', 5, 2)->default(0);
    $table->decimal('aum', 15, 2)->default(0);
    $table->integer('copiers_count')->default(0);
    $table->decimal('sharpe_ratio', 8, 2)->default(0);
    $table->decimal('max_drawdown', 5, 2)->default(0);
    $table->decimal('avg_trade_duration', 5, 2)->default(0);
    $table->integer('total_trades')->default(0);
    $table->enum('risk_level', ['Low', 'Medium', 'High'])->default('Medium');
    $table->decimal('copy_fee', 5, 2)->default(0.1);
    $table->decimal('profit_share', 5, 2)->default(0.1);
    $table->timestamps();
});
```

#### market_pairs
```php
Schema::create('market_pairs', function (Blueprint $table) {
    $table->id();
    $table->string('symbol')->unique();
    $table->string('name');
    $table->decimal('price', 20, 8);
    $table->decimal('change_24h', 8, 2)->default(0);
    $table->decimal('volume_24h', 20, 2)->default(0);
    $table->decimal('market_cap', 20, 2)->default(0);
    $table->json('sparkline_data')->nullable();
    $table->timestamps();
});
```
#### portfolios
```php
Schema::create('portfolios', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->onDelete('cascade');
    $table->decimal('total_value', 15, 2)->default(0);
    $table->decimal('daily_pnl', 15, 2)->default(0);
    $table->decimal('unrealized_pnl', 15, 2)->default(0);
    $table->decimal('total_profit', 15, 2)->default(0);
    $table->decimal('total_fees_paid', 15, 2)->default(0);
    $table->timestamps();
    
    $table->index('user_id');
});
```

#### copies
```php
Schema::create('copies', function (Blueprint $table) {
    $table->id();
    $table->foreignId('portfolio_id')->constrained()->onDelete('cascade');
    $table->foreignId('trader_id')->constrained()->onDelete('cascade');
    $table->decimal('allocation', 15, 2);
    $table->decimal('current_value', 15, 2);
    $table->decimal('total_roi', 10, 2)->default(0);
    $table->decimal('daily_pnl', 15, 2)->default(0);
    $table->decimal('stop_loss_percent', 5, 2);
    $table->boolean('auto_protection_enabled')->default(true);
    $table->timestamp('copy_start_date');
    $table->timestamps();
    
    $table->index(['portfolio_id', 'trader_id']);
    $table->unique(['portfolio_id', 'trader_id']);
});
```

#### trade_history
```php
Schema::create('trade_history', function (Blueprint $table) {
    $table->id();
    $table->foreignId('trader_id')->constrained()->onDelete('cascade');
    $table->string('pair');
    $table->enum('side', ['Long', 'Short']);
    $table->decimal('entry_price', 20, 8);
    $table->decimal('exit_price', 20, 8);
    $table->decimal('size', 15, 2);
    $table->decimal('pnl', 15, 2);
    $table->decimal('pnl_percentage', 8, 2);
    $table->decimal('fees', 15, 2);
    $table->timestamp('entry_time');
    $table->timestamp('exit_time');
    $table->timestamps();
    
    $table->index('trader_id');
    $table->index('entry_time');
});
```

#### open_positions
```php
Schema::create('open_positions', function (Blueprint $table) {
    $table->id();
    $table->foreignId('trader_id')->constrained()->onDelete('cascade');
    $table->string('pair');
    $table->enum('side', ['Long', 'Short']);
    $table->decimal('entry_price', 20, 8);
    $table->decimal('current_price', 20, 8);
    $table->decimal('size', 15, 2);
    $table->decimal('pnl', 15, 2);
    $table->decimal('pnl_percentage', 8, 2);
    $table->timestamp('entry_time');
    $table->timestamps();
    
    $table->index('trader_id');
});
```

#### performance_history
```php
Schema::create('performance_history', function (Blueprint $table) {
    $table->id();
    $table->foreignId('trader_id')->constrained()->onDelete('cascade');
    $table->timestamp('timestamp');
    $table->decimal('value', 15, 2);
    $table->decimal('daily_return', 8, 2);
    $table->timestamps();
    
    $table->index('trader_id');
    $table->index('timestamp');
});
```
## Model Relationships

### User Model
```php
class User extends Authenticatable
{
    public function portfolio()
    {
        return $this->hasOne(Portfolio::class);
    }
    
    public function copies()
    {
        return $this->hasManyThrough(Copy::class, Portfolio::class);
    }
}
```

### Trader Model
```php
class Trader extends Model
{
    protected $fillable = [
        'username', 'avatar', 'bio', 'total_roi', 'roi_30d', 'pnl', 
        'win_rate', 'aum', 'copiers_count', 'sharpe_ratio', 'max_drawdown',
        'avg_trade_duration', 'total_trades', 'risk_level', 'copy_fee', 'profit_share'
    ];
    
    protected $casts = [
        'total_roi' => 'decimal:2',
        'roi_30d' => 'decimal:2',
        'pnl' => 'decimal:2',
        'win_rate' => 'decimal:2',
        'aum' => 'decimal:2',
        'copiers_count' => 'integer',
        'sharpe_ratio' => 'decimal:2',
        'max_drawdown' => 'decimal:2',
        'avg_trade_duration' => 'decimal:2',
        'total_trades' => 'integer',
        'copy_fee' => 'decimal:2',
        'profit_share' => 'decimal:2',
    ];
    
    public function tradeHistory()
    {
        return $this->hasMany(TradeHistory::class);
    }
    
    public function openPositions()
    {
        return $this->hasMany(OpenPosition::class);
    }
    
    public function performanceHistory()
    {
        return $this->hasMany(PerformanceHistory::class);
    }
    
    public function copies()
    {
        return $this->hasMany(Copy::class);
    }
    
    public function getRiskLevelAttribute()
    {
        if ($this->max_drawdown < 10) return 'Low';
        if ($this->max_drawdown <= 25) return 'Medium';
        return 'High';
    }
}
```

### MarketPair Model
```php
class MarketPair extends Model
{
    protected $fillable = [
        'symbol', 'name', 'price', 'change_24h', 
        'volume_24h', 'market_cap', 'sparkline_data'
    ];
    
    protected $casts = [
        'price' => 'decimal:8',
        'change_24h' => 'decimal:2',
        'volume_24h' => 'decimal:2',
        'market_cap' => 'decimal:2',
        'sparkline_data' => 'json',
    ];
}
```
### Portfolio Model
```php
class Portfolio extends Model
{
    protected $fillable = [
        'user_id', 'total_value', 'daily_pnl', 'unrealized_pnl', 
        'total_profit', 'total_fees_paid'
    ];
    
    protected $casts = [
        'total_value' => 'decimal:2',
        'daily_pnl' => 'decimal:2',
        'unrealized_pnl' => 'decimal:2',
        'total_profit' => 'decimal:2',
        'total_fees_paid' => 'decimal:2',
    ];
    
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    
    public function copies()
    {
        return $this->hasMany(Copy::class);
    }
}
```

### Copy Model
```php
class Copy extends Model
{
    protected $fillable = [
        'portfolio_id', 'trader_id', 'allocation', 'current_value', 
        'total_roi', 'daily_pnl', 'stop_loss_percent', 'auto_protection_enabled', 
        'copy_start_date'
    ];
    
    protected $casts = [
        'allocation' => 'decimal:2',
        'current_value' => 'decimal:2',
        'total_roi' => 'decimal:2',
        'daily_pnl' => 'decimal:2',
        'stop_loss_percent' => 'decimal:2',
        'copy_start_date' => 'datetime',
    ];
    
    public function portfolio()
    {
        return $this->belongsTo(Portfolio::class);
    }
    
    public function trader()
    {
        return $this->belongsTo(Trader::class);
    }
}
```
## API Endpoint Structure

### Routes Configuration (routes/api.php)

```php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TraderController;
use App\Http\Controllers\Api\PortfolioController;
use App\Http\Controllers\Api\MarketController;
use App\Http\Controllers\Api\CopyController;

Route::prefix('v1')->group(function () {
    // Public endpoints
    Route::get('/traders', [TraderController::class, 'index']);
    Route::get('/traders/{id}', [TraderController::class, 'show']);
    Route::get('/traders/{id}/performance', [TraderController::class, 'performance']);
    Route::get('/traders/{id}/statistics', [TraderController::class, 'statistics']);
    Route::get('/traders/{id}/positions', [TraderController::class, 'positions']);
    Route::get('/traders/{id}/history', [TraderController::class, 'tradeHistory']);
    Route::get('/traders/search', [TraderController::class, 'search']);
    
    Route::get('/markets', [MarketController::class, 'index']);
    Route::get('/markets/{pairId}', [MarketController::class, 'show']);
    
    // Auth endpoints
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    
    // Protected endpoints
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/user', [AuthController::class, 'user']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        
        // Portfolio endpoints
        Route::get('/portfolios/{userId}', [PortfolioController::class, 'show']);
        Route::post('/portfolios/{userId}/update', [PortfolioController::class, 'update']);
        
        // Copy endpoints
        Route::post('/copies', [CopyController::class, 'store']);
        Route::delete('/copies/{copyId}', [CopyController::class, 'destroy']);
        Route::put('/copies/{copyId}', [CopyController::class, 'update']);
    });
});
```

### WebSocket Routes (routes/channels.php)

```php
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('prices.{pairId}', function ($user, $pairId) {
    return $user ? ['id' => $user->id, 'name' => $user->username] : true;
});

Broadcast::channel('portfolio.{userId}', function ($user, $userId) {
    return (int) $user->id === (int) $userId;
});
```
## Controller Design

### AuthController

Handles authentication operations using Laravel Sanctum.

```php
class AuthController extends Controller
{
    public function register(RegisterRequest $request)
    {
        $validated = $request->validated();
        
        DB::beginTransaction();
        try {
            $user = User::create([
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'username' => $validated['username'] ?? null,
            ]);
            
            Portfolio::create(['user_id' => $user->id]);
            
            $token = $user->createToken('apextrade')->plainTextToken;
            
            DB::commit();
            
            return response()->json([
                'data' => [
                    'user' => new UserResource($user),
                    'token' => $token,
                ],
                'meta' => ['message' => 'Registration successful'],
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => ['message' => 'Registration failed', 'code' => 500],
            ], 500);
        }
    }
    
    public function login(LoginRequest $request)
    {
        $credentials = $request->validated();
        
        if (!Auth::attempt($credentials)) {
            return response()->json([
                'error' => ['message' => 'Invalid credentials', 'code' => 401],
            ], 401);
        }
        
        $user = User::where('email', $credentials['email'])->first();
        $token = $user->createToken('apextrade')->plainTextToken;
        
        return response()->json([
            'data' => [
                'user' => new UserResource($user),
                'token' => $token,
            ],
            'meta' => ['message' => 'Login successful'],
        ]);
    }
    
    public function user(Request $request)
    {
        return response()->json([
            'data' => new UserResource($request->user()),
        ]);
    }
    
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        
        return response()->json([
            'data' => ['message' => 'Logged out successfully'],
        ]);
    }
}
```
### TraderController

Handles trader discovery, search, and profile endpoints.

```php
class TraderController extends Controller
{
    public function index(TradersRequest $request)
    {
        $validated = $request->validated();
        
        $query = Trader::with(['performanceHistory']);
        
        // Filter by risk level
        if ($riskLevel = $validated['risk_level'] ?? null) {
            $query->where('risk_level', $riskLevel);
        }
        
        // Search
        if ($search = $validated['search'] ?? null) {
            $query->where('username', 'like', "%{$search}%");
        }
        
        // Sorting
        $sortBy = $validated['sort'] ?? 'roi_30d';
        $direction = $validated['direction'] ?? 'desc';
        $validSortColumns = ['roi_30d', 'pnl', 'win_rate', 'aum', 'copiers_count'];
        
        if (in_array($sortBy, $validSortColumns)) {
            $query->orderBy($sortBy, $direction);
        }
        
        $traders = $query->paginate($validated['per_page'] ?? 20);
        
        return response()->json([
            'data' => TraderResource::collection($traders),
            'meta' => [
                'pagination' => [
                    'current_page' => $traders->currentPage(),
                    'per_page' => $traders->perPage(),
                    'total' => $traders->total(),
                    'last_page' => $traders->lastPage(),
                ],
            ],
        ]);
    }
    
    public function show(string $id)
    {
        $trader = Trader::with([
            'performanceHistory',
            'openPositions',
            'tradeHistory',
        ])->findOrFail($id);
        
        return response()->json([
            'data' => new TraderResource($trader),
        ]);
    }
    
    public function performance(string $id, Request $request)
    {
        $trader = Trader::findOrFail($id);
        
        $timeframe = $request->get('timeframe', '30d');
        $days = match ($timeframe) {
            '7d' => 7,
            '30d' => 30,
            '90d' => 90,
            default => 30,
        };
        
        $history = $trader->performanceHistory()
            ->orderBy('timestamp', 'desc')
            ->limit($days + 1)
            ->get()
            ->reverse()
            ->values();
        
        return response()->json([
            'data' => [
                'data_points' => $history->map(fn($h) => [
                    'timestamp' => $h->timestamp->toISOString(),
                    'value' => $h->value,
                    'daily_return' => $h->daily_return,
                ]),
            ],
        ]);
    }
}
```
### PortfolioController

Handles portfolio management operations.

```php
class PortfolioController extends Controller
{
    public function show(string $userId)
    {
        $portfolio = Portfolio::with(['copies.trader', 'user'])
            ->where('user_id', $userId)
            ->firstOrFail();
        
        return response()->json([
            'data' => new PortfolioResource($portfolio),
        ]);
    }
    
    public function update(UpdatePortfolioRequest $request, string $userId)
    {
        $validated = $request->validated();
        
        $portfolio = Portfolio::where('user_id', $userId)->firstOrFail();
        
        DB::beginTransaction();
        try {
            if (isset($validated['total_value'])) {
                $portfolio->total_value = $validated['total_value'];
            }
            
            $portfolio->save();
            
            DB::commit();
            
            return response()->json([
                'data' => new PortfolioResource($portfolio),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => ['message' => 'Failed to update portfolio', 'code' => 500],
            ], 500);
        }
    }
}
```

### CopyController

Handles copy trader operations.

```php
class CopyController extends Controller
{
    public function store(CreateCopyRequest $request)
    {
        $validated = $request->validated();
        
        $portfolio = Portfolio::where('user_id', $validated['user_id'])->firstOrFail();
        $trader = Trader::findOrFail($validated['trader_id']);
        
        // Validate allocation range
        if ($validated['allocation'] < 10) {
            return response()->json([
                'error' => ['message' => 'Allocation must be at least $10', 'code' => 422],
                'errors' => ['allocation' => ['Allocation must be at least $10']],
            ], 422);
        }
        
        // Validate stop loss range
        if ($validated['stop_loss_percent'] < 1 || $validated['stop_loss_percent'] > 50) {
            return response()->json([
                'error' => ['message' => 'Stop loss must be between 1% and 50%', 'code' => 422],
                'errors' => ['stop_loss_percent' => ['Stop loss must be between 1% and 50%']],
            ], 422);
        }
        
        DB::beginTransaction();
        try {
            // Check if already copying
            $existingCopy = Copy::where('portfolio_id', $portfolio->id)
                ->where('trader_id', $trader->id)
                ->first();
            
            if ($existingCopy) {
                return response()->json([
                    'error' => ['message' => 'Already copying this trader', 'code' => 422],
                    'errors' => ['trader_id' => ['Already copying this trader']],
                ], 422);
            }
            
            // Check sufficient funds
            if ($validated['allocation'] > $portfolio->total_value) {
                return response()->json([
                    'error' => ['message' => 'Insufficient portfolio value', 'code' => 422],
                    'errors' => ['allocation' => ['Insufficient portfolio value']],
                ], 422);
            }
            
            // Create copy relationship
            $copy = Copy::create([
                'portfolio_id' => $portfolio->id,
                'trader_id' => $trader->id,
                'allocation' => $validated['allocation'],
                'current_value' => $validated['allocation'],
                'stop_loss_percent' => $validated['stop_loss_percent'],
                'auto_protection_enabled' => true,
                'copy_start_date' => now(),
            ]);
            
            // Deduct from portfolio value
            $portfolio->update(['total_value' => $portfolio->total_value - $validated['allocation']]);
            
            DB::commit();
            
            // Broadcast portfolio update
            event(new PortfolioUpdated($portfolio->user_id, $portfolio));
            
            return response()->json([
                'data' => [
                    'copy' => new CopyResource($copy),
                    'portfolio' => new PortfolioResource($portfolio),
                ],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => ['message' => 'Failed to copy trader', 'code' => 500],
            ], 500);
        }
    }
}
```
### MarketController

Handles market data endpoints.

```php
class MarketController extends Controller
{
    public function index(Request $request)
    {
        $query = MarketPair::query();
        
        // Filter by 24h change (gainers/losers)
        if ($filter = $request->get('filter')) {
            if ($filter === 'gainers') {
                $query->where('change_24h', '>', 0);
            } elseif ($filter === 'losers') {
                $query->where('change_24h', '<', 0);
            }
        }
        
        // Sort
        $sortBy = $request->get('sort', 'symbol');
        $direction = $request->get('direction', 'asc');
        $validSortColumns = ['price', 'change_24h', 'volume_24h', 'market_cap'];
        
        if (in_array($sortBy, $validSortColumns)) {
            $query->orderBy($sortBy, $direction);
        }
        
        // Search
        if ($search = $request->get('search')) {
            $query->where(function($q) use ($search) {
                $q->where('symbol', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%");
            });
        }
        
        $pairs = $query->paginate($request->get('per_page', 50));
        
        return response()->json([
            'data' => MarketPairResource::collection($pairs),
            'meta' => [
                'pagination' => [
                    'current_page' => $pairs->currentPage(),
                    'per_page' => $pairs->perPage(),
                    'total' => $pairs->total(),
                    'last_page' => $pairs->lastPage(),
                ],
            ],
        ]);
    }
    
    public function show(string $pairId)
    {
        $pair = MarketPair::findOrFail($pairId);
        
        return response()->json([
            'data' => new MarketPairResource($pair),
        ]);
    }
}
```
## Service Layer Design

### MarketDataService

Handles market data retrieval, caching, and real-time updates.

```php
class MarketDataService
{
    protected $cache;
    protected $redis;
    
    public function __construct(CacheService $cacheService)
    {
        $this->cache = $cacheService;
        $this->redis = Redis::connection();
    }
    
    /**
     * Get all market pairs with caching
     */
    public function getMarketPairs(): Collection
    {
        $cacheKey = 'market_pairs_all';
        
        return $this->cache->remember($cacheKey, now()->addMinutes(1), function () {
            return MarketPair::all();
        });
    }
    
    /**
     * Get single market pair by ID
     */
    public function getMarketPairById(string $pairId): ?MarketPair
    {
        return MarketPair::find($pairId);
    }
    
    /**
     * Update market pair prices from external API
     */
    public function refreshMarketPrices(): void
    {
        $pairs = MarketPair::all();
        
        foreach ($pairs as $pair) {
            // Fetch from external API (CoinGecko, Binance, etc.)
            $apiData = $this->fetchMarketDataFromApi($pair->symbol);
            
            if ($apiData) {
                $pair->update([
                    'price' => $apiData['price'],
                    'change_24h' => $apiData['change_24h'],
                    'volume_24h' => $apiData['volume_24h'],
                    'market_cap' => $apiData['market_cap'],
                ]);
                
                // Update cache
                $this->cache->forget("market_pair_{$pair->id}");
                $this->cache->forget('market_pairs_all');
                
                // Broadcast price update
                event(new MarketPriceUpdated($pair));
            }
        }
    }
    
    /**
     * Get price history for chart data
     */
    public function getPriceHistory(string $pairId, string $timeframe = '30d'): array
    {
        $trader = Trader::find($pairId); // Use trader ID for demo data
        
        if (!$trader) {
            return [];
        }
        
        $days = match ($timeframe) {
            '7d' => 7,
            '30d' => 30,
            '90d' => 90,
            default => 30,
        };
        
        $history = $trader->performanceHistory()
            ->orderBy('timestamp', 'desc')
            ->limit($days + 1)
            ->get()
            ->reverse()
            ->values();
        
        return $history->map(fn($h) => [
            'timestamp' => $h->timestamp->timestamp,
            'value' => $h->value,
        ])->toArray();
    }
    
    /**
     * Calculate SVG path data for charts
     */
    public function getChartSvgPath(string $pairId, string $timeframe = '30d'): array
    {
        $history = $this->getPriceHistory($pairId, $timeframe);
        
        if (empty($history)) {
            return ['min_value' => 0, 'max_value' => 0, 'data_points' => []];
        }
        
        $values = array_column($history, 'value');
        $minValue = min($values);
        $maxValue = max($values);
        
        // Generate SVG path coordinates
        $dataPoints = [];
        $range = $maxValue - $minValue ?: 1;
        
        foreach ($history as $index => $point) {
            $x = ($index / (count($history) - 1)) * 100;
            $y = 100 - (($point['value'] - $minValue) / $range) * 100;
            $dataPoints[] = ['x' => round($x, 2), 'y' => round($y, 2)];
        }
        
        return [
            'min_value' => round($minValue, 2),
            'max_value' => round($maxValue, 2),
            'data_points' => $dataPoints,
        ];
    }
}
```
### PortfolioService

Handles portfolio management logic.

```php
class PortfolioService
{
    /**
     * Get portfolio for user
     */
    public function getPortfolio(int $userId): Portfolio
    {
        return Portfolio::where('user_id', $userId)->firstOrFail();
    }
    
    /**
     * Calculate portfolio metrics
     */
    public function calculateMetrics(Portfolio $portfolio): array
    {
        $metrics = [
            'total_value' => $portfolio->total_value,
            'daily_pnl' => $portfolio->daily_pnl,
            'unrealized_pnl' => $portfolio->unrealized_pnl,
            'total_profit' => $portfolio->total_profit,
            'total_fees_paid' => $portfolio->total_fees_paid,
        ];
        
        // Calculate from copied traders
        $copiedTraders = $portfolio->copies;
        
        if ($copiedTraders->isEmpty()) {
            return $metrics;
        }
        
        $metrics['total_value'] = $copiedTraders->sum('allocation');
        $metrics['daily_pnl'] = $copiedTraders->sum('daily_pnl');
        $metrics['unrealized_pnl'] = $copiedTraders->sum(function($copy) {
            return $copy->current_value - $copy->allocation;
        });
        $metrics['total_profit'] = $copiedTraders->sum(function($copy) {
            return max(0, $copy->current_value - $copy->allocation);
        });
        $metrics['total_fees_paid'] = $metrics['total_profit'] * 0.1;
        
        return $metrics;
    }
    
    /**
     * Copy trader with validation
     */
    public function copyTrader(int $userId, int $traderId, float $allocation, float $stopLossPercent): array
    {
        $portfolio = Portfolio::where('user_id', $userId)->firstOrFail();
        $trader = Trader::findOrFail($traderId);
        
        // Validation
        if ($allocation < 10) {
            return ['success' => false, 'error' => 'Minimum allocation is $10'];
        }
        
        if ($stopLossPercent < 1 || $stopLossPercent > 50) {
            return ['success' => false, 'error' => 'Stop loss must be between 1% and 50%'];
        }
        
        if ($allocation > $portfolio->total_value) {
            return ['success' => false, 'error' => 'Insufficient portfolio value'];
        }
        
        DB::beginTransaction();
        try {
            // Check existing copy
            $existing = Copy::where('portfolio_id', $portfolio->id)
                ->where('trader_id', $traderId)
                ->first();
            
            if ($existing) {
                return ['success' => false, 'error' => 'Already copying this trader'];
            }
            
            // Create copy
            $copy = Copy::create([
                'portfolio_id' => $portfolio->id,
                'trader_id' => $traderId,
                'allocation' => $allocation,
                'current_value' => $allocation,
                'stop_loss_percent' => $stopLossPercent,
                'copy_start_date' => now(),
            ]);
            
            // Update portfolio
            $portfolio->update(['total_value' => $portfolio->total_value - $allocation]);
            
            DB::commit();
            
            // Broadcast update
            event(new PortfolioUpdated($userId, $portfolio));
            
            return [
                'success' => true,
                'copy' => $copy,
                'portfolio' => $portfolio,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            return ['success' => false, 'error' => 'Failed to copy trader'];
        }
    }
    
    /**
     * Stop copying trader
     */
    public function stopCopying(int $userId, int $copyId): array
    {
        $portfolio = Portfolio::where('user_id', $userId)->firstOrFail();
        $copy = Copy::where('id', $copyId)
            ->where('portfolio_id', $portfolio->id)
            ->firstOrFail();
        
        DB::beginTransaction();
        try {
            $allocationBack = $copy->current_value;
            
            $copy->delete();
            
            // Update portfolio
            $portfolio->update(['total_value' => $portfolio->total_value + $allocationBack]);
            
            DB::commit();
            
            // Broadcast update
            event(new PortfolioUpdated($userId, $portfolio));
            
            return ['success' => true, 'portfolio' => $portfolio];
        } catch (\Exception $e) {
            DB::rollBack();
            return ['success' => false, 'error' => 'Failed to stop copying'];
        }
    }
}
```
## Authentication Flow

### Laravel Sanctum Setup

1. Install Sanctum:
```bash
composer require laravel/sanctum
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"
php artisan migrate
```

2. Configure `app/Http/Middleware/Authenticate.php`:
```php
protected function unauthenticated($request, array $guards)
{
    return $request->expectsJson()
        ? response()->json(['error' => 'Unauthenticated.'], 401)
        : redirect()->guest(route('login'));
}
```

3. Configure `config/cors.php`:
```php
return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],
    'allowed_methods' => ['*'],
    'allowed_origins' => ['http://localhost:5173', 'https://your-frontend.com'],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => true,
];
```

4. Frontend integration:
```javascript
// Before API calls
axios.get('/sanctum/csrf-cookie').then(() => {
  // Now make auth requests
});

// Login request
axios.post('/api/v1/auth/login', {
  email: 'user@example.com',
  password: 'password'
}).then(response => {
  localStorage.setItem('token', response.data.data.token);
});

// Add token to requests
axios.defaults.headers.common['Authorization'] = `Bearer ${token}`;
```
## WebSocket Setup

### Laravel WebSockets Configuration

1. Install Laravel WebSockets:
```bash
composer require beyondcode/laravel-websockets
php artisan vendor:publish --provider="BeyondCode\WebSocket LaravelWebSockets\WebSocketServiceProvider"
php artisan migrate
```

2. Configure `config/broadcasting.php`:
```php
'pusher' => [
    'driver' => 'pusher',
    'key' => env('PUSHER_APP_KEY'),
    'secret' => env('PUSHER_APP_SECRET'),
    'app_id' => env('PUSHER_APP_ID'),
    'options' => [
        'cluster' => env('PUSHER_APP_CLUSTER'),
        'host' => env('WEBSOCKETS_HOST', '127.0.0.1'),
        'port' => env('WEBSOCKETS_PORT', 6001),
        'scheme' => 'http',
        'useTLS' => false,
        'encrypted' => false,
    ],
],
```

3. Configure `config/database.php` for Redis broadcasting:
```php
'redis' => [
    'client' => env('REDIS_CLIENT', 'phpredis'),
    'options' => [
        'cluster' => env('REDIS_CLUSTER', 'redis'),
        'prefix' => env('REDIS_PREFIX', 'apextrade_'),
    ],
    'default' => [
        'host' => env('REDIS_HOST', '127.0.0.1'),
        'password' => env('REDIS_PASSWORD', null),
        'port' => env('REDIS_PORT', 6379),
        'database' => env('REDIS_DB', '0'),
    ],
],
```

4. Create event for price updates:
```php
// app/Events/MarketPriceUpdated.php
class MarketPriceUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;
    
    public $pair;
    
    public function __construct(MarketPair $pair)
    {
        $this->pair = $pair;
    }
    
    public function broadcastOn()
    {
        return new Channel('prices.' . $this->pair->id);
    }
    
    public function broadcastWith()
    {
        return [
            'pair_id' => $this->pair->id,
            'symbol' => $this->pair->symbol,
            'price' => $this->pair->price,
            'change_24h' => $this->pair->change_24h,
            'volume_24h' => $this->pair->volume_24h,
            'market_cap' => $this->pair->market_cap,
            'timestamp' => now()->toISOString(),
        ];
    }
}
```
5. Frontend WebSocket integration:
```javascript
// assets/js/services/WebSocketService.js
class WebSocketService {
  constructor() {
    this.connection = null;
    this.subscribedChannels = new Set();
  }
  
  connect() {
    this.connection = new WebSocket('ws://localhost:6001/app/key');
    
    this.connection.onopen = () => {
      console.log('WebSocket connected');
    };
    
    this.connection.onmessage = (event) => {
      const data = JSON.parse(event.data);
      this.handleMessage(data);
    };
    
    this.connection.onclose = () => {
      console.log('WebSocket disconnected');
      // Reconnect with exponential backoff
      setTimeout(() => this.connect(), 1000);
    };
  }
  
  subscribeToPair(pairId) {
    if (!this.subscribedChannels.has(pairId)) {
      this.subscribedChannels.add(pairId);
      // Send subscription message to server
      this.connection.send(JSON.stringify({
        event: 'pusher:subscribe',
        data: { channel: `prices.${pairId}` }
      }));
    }
  }
  
  unsubscribeFromPair(pairId) {
    this.subscribedChannels.delete(pairId);
    this.connection.send(JSON.stringify({
      event: 'pusher:unsubscribe',
      data: { channel: `prices.${pairId}` }
    }));
  }
  
  handleMessage(data) {
    if (data.event === 'MarketPriceUpdated') {
      const channel = data.channel.replace('prices.', '');
      this.onPriceUpdate(channel, data.data);
    }
  }
  
  onPriceUpdate(pairId, priceData) {
    // Emit to subscribers
    this.priceUpdateListeners.forEach(listener => listener(priceData));
  }
  
  addPriceUpdateListener(callback) {
    this.priceUpdateListeners.push(callback);
  }
  
  removePriceUpdateListener(callback) {
    const index = this.priceUpdateListeners.indexOf(callback);
    if (index > -1) {
      this.priceUpdateListeners.splice(index, 1);
    }
  }
}
```
## Caching Strategy

### Redis Configuration

1. Install predis/predis:
```bash
composer require predis/predis
```

2. Configure `config/cache.php`:
```php
'redis' => [
    'driver' => 'redis',
    'connection' => 'cache',
],

'connections' => [
    'redis' => [
        'driver' => 'redis',
        'connection' => 'cache',
    ],
],
```

3. Configure `config/database.php`:
```php
'redis' => [
    'client' => env('REDIS_CLIENT', 'predis'),
    'options' => [
        'cluster' => env('REDIS_CLUSTER', 'redis'),
        'prefix' => env('REDIS_PREFIX', 'apextrade_'),
    ],
    'cache' => [
        'host' => env('REDIS_HOST', '127.0.0.1'),
        'password' => env('REDIS_PASSWORD', null),
        'port' => env('REDIS_PORT', 6379),
        'database' => env('REDIS_CACHE_DB', '1'),
    ],
],
```

### CacheService

```php
class CacheService
{
    protected $cache;
    
    public function __construct(CacheRepository $cache)
    {
        $this->cache = $cache;
    }
    
    /**
     * Remember cache with TTL
     */
    public function remember(string $key, $ttl, Closure $callback)
    {
        return $this->cache->remember($key, $ttl, $callback);
    }
    
    /**
     * Store cache with TTL
     */
    public function put(string $key, $value, $ttl)
    {
        return $this->cache->put($key, $value, $ttl);
    }
    
    /**
     * Get from cache
     */
    public function get(string $key, $default = null)
    {
        return $this->cache->get($key, $default);
    }
    
    /**
     * Forget from cache
     */
    public function forget(string $key)
    {
        return $this->cache->forget($key);
    }
    
    /**
     * Clear all cache
     */
    public function flush()
    {
        return $this->cache->flush();
    }
}
```

### Cache Keys

```php
// Market data
'market_pairs_all' // Cache for 1 minute
'market_pair_{id}' // Cache for 30 seconds

// Trader data
'traders_list_{page}_{sort}_{direction}' // Cache for 5 minutes
'trader_{id}' // Cache for 5 minutes
'trader_{id}_performance_{timeframe}' // Cache for 1 minute

// Portfolio data
'portfolio_{user_id}' // Cache for 30 seconds (shorter for real-time)
'portfolio_{user_id}_copies' // Cache for 30 seconds
```
## File Structure for Frontend Assets

### CSS Organization

```
assets/css/
├── app.css              # Main application stylesheet
├── components/          # Component-specific styles
│   ├── navbar.css
│   ├── footer.css
│   ├── tickerTape.css
│   ├── statsBar.css
│   ├── livePricePanel.css
│   ├── traderCard.css
│   ├── copyTraderModal.css
│   └── equityCurveChart.css
├── layouts/             # Layout-specific styles
│   ├── main.css
│   └── auth.css
├── utilities/           # Utility classes
│   ├── colors.css
│   ├── typography.css
│   └── spacing.css
├── themes/              # Theme variables
│   └── variables.css
└── vendor/              # Third-party styles
    └── chart.css
```

### JavaScript Organization

```
assets/js/
├── main.js              # Application entry point
├── components/          # React components
│   ├── layout/          # Layout components
│   │   ├── Navbar.jsx
│   │   ├── Footer.jsx
│   │   └── MainLayout.jsx
│   ├── traders/         # Trader-related components
│   │   ├── TraderCard.jsx
│   │   ├── TraderList.jsx
│   │   └── TraderProfile.jsx
│   ├── markets/         # Market data components
│   │   ├── TickerTape.jsx
│   │   ├── LivePricePanel.jsx
│   │   └── MarketPairCard.jsx
│   ├── portfolio/       # Portfolio components
│   │   ├── PortfolioSummary.jsx
│   │   ├── EquityCurveChart.jsx
│   │   └── StatsBar.jsx
│   ├── modals/          # Modal components
│   │   ├── CopyTraderModal.jsx
│   │   └── ModalOverlay.jsx
│   └── common/          # Shared components
│       ├── ChartSVG.jsx
│       └── SimpleRouter.jsx
├── services/            # API and service layers
│   ├── ApiService.js    # Base API client
│   ├── MarketService.js
│   ├── TraderService.js
│   ├── PortfolioService.js
│   └── WebSocketService.js
├── store/               # State management
│   ├── store.js         # Redux store
│   ├── providers/       # Context providers
│   │   ├── AppStateContext.js
│   │   └── AuthContext.js
│   ├── reducers/        # Redux reducers
│   │   ├── authReducer.js
│   │   ├── marketsReducer.js
│   │   ├── portfolioReducer.js
│   │   └── uiReducer.js
│   └── services/        # Redux service layer
│       └── PortfolioService.js
├── utils/               # Utility functions
│   ├── format.js        # Number and date formatting
│   ├── validation.js    # Input validation
│   └── animation.js     # Animation utilities
└── config/              # Configuration
    ├── api.js           # API configuration
    └── settings.js      # Application settings
```
## API Response Formatting

### JSON Resource Classes

```php
// app/Http/Resources/TraderResource.php
class TraderResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'username' => $this->username,
            'avatar' => $this->avatar,
            'bio' => $this->bio,
            'total_roi' => round($this->total_roi, 2),
            'roi_30d' => round($this->roi_30d, 2),
            'pnl' => round($this->pnl, 2),
            'win_rate' => round($this->win_rate * 100, 2),
            'aum' => round($this->aum, 2),
            'copiers_count' => $this->copiers_count,
            'sharpe_ratio' => round($this->sharpe_ratio, 2),
            'max_drawdown' => round($this->max_drawdown, 2),
            'avg_trade_duration' => round($this->avg_trade_duration, 2),
            'total_trades' => $this->total_trades,
            'risk_level' => $this->risk_level,
            'copy_fee' => round($this->copy_fee * 100, 2),
            'profit_share' => round($this->profit_share * 100, 2),
            'formatted_stats' => [
                'roi_30d' => formatPercentage($this->roi_30d / 100),
                'win_rate' => formatPercentage($this->win_rate),
                'total_roi' => formatPercentage($this->total_roi / 100),
                'pnl' => formatCurrency($this->pnl, '$'),
                'aum' => formatCurrency($this->aum, '$'),
                'max_drawdown' => formatPercentage($this->max_drawdown / 100),
                'copiers_count' => formatNumber($this->copiers_count),
            ],
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
        ];
    }
}

// app/Http/Resources/PortfolioResource.php
class PortfolioResource extends JsonResource
{
    public function toArray($request)
    {
        $metrics = $this->resource;
        
        return [
            'user_id' => $metrics->user_id,
            'total_value' => round($metrics->total_value, 2),
            'daily_pnl' => round($metrics->daily_pnl, 2),
            'unrealized_pnl' => round($metrics->unrealized_pnl, 2),
            'total_profit' => round($metrics->total_profit, 2),
            'total_fees_paid' => round($metrics->total_fees_paid, 2),
            'copied_traders' => CopyResource::collection(
                $this->resource->copies ?? []
            ),
            'created_at' => $metrics->created_at?->toISOString(),
            'updated_at' => $metrics->updated_at?->toISOString(),
        ];
    }
}
```

### Error Response Format

```php
// app/Exceptions/Handler.php
public function render($request, Throwable $e)
{
    if ($request->expectsJson()) {
        if ($e instanceof ValidationException) {
            return response()->json([
                'error' => [
                    'message' => 'Validation failed',
                    'code' => 422,
                ],
                'errors' => $e->errors(),
            ], 422);
        }
        
        if ($e instanceof ModelNotFoundException) {
            return response()->json([
                'error' => [
                    'message' => 'Resource not found',
                    'code' => 404,
                ],
            ], 404);
        }
        
        if ($e instanceof UnauthorizedException) {
            return response()->json([
                'error' => [
                    'message' => 'Unauthorized',
                    'code' => 401,
                ],
            ], 401);
        }
        
        // Log exception and return generic error
        \Log::error($e);
        
        return response()->json([
            'error' => [
                'message' => 'An error occurred',
                'code' => 500,
            ],
        ], 500);
    }
    
    return parent::render($request, $e);
}
```
## Validation Rules

### Request Classes

```php
// app/Http/Requests/Auth/LoginRequest.php
class LoginRequest extends FormRequest
{
    public function rules()
    {
        return [
            'email' => 'required|email',
            'password' => 'required|string|min:8',
        ];
    }
    
    public function messages()
    {
        return [
            'email.required' => 'Email is required',
            'email.email' => 'Please enter a valid email address',
            'password.required' => 'Password is required',
            'password.min' => 'Password must be at least 8 characters',
        ];
    }
}

// app/Http/Requests/Copy/CreateCopyRequest.php
class CreateCopyRequest extends FormRequest
{
    public function rules()
    {
        return [
            'user_id' => 'required|integer|exists:users,id',
            'trader_id' => 'required|integer|exists:traders,id',
            'allocation' => 'required|numeric|min:10|max:10000000',
            'stop_loss_percent' => 'required|numeric|min:1|max:50',
        ];
    }
    
    public function messages()
    {
        return [
            'allocation.min' => 'Allocation must be at least $10',
            'allocation.max' => 'Allocation must not exceed $10,000,000',
            'stop_loss_percent.min' => 'Stop loss must be at least 1%',
            'stop_loss_percent.max' => 'Stop loss must not exceed 50%',
        ];
    }
}
```

### Trader Request

```php
// app/Http/Requests/Trader/SearchTradersRequest.php
class SearchTradersRequest extends FormRequest
{
    public function rules()
    {
        return [
            'query' => 'nullable|string|max:100',
            'sort' => 'nullable|string|in:roi_30d,pnl,win_rate,aum,copiers_count',
            'direction' => 'nullable|string|in:asc,desc',
            'risk_level' => 'nullable|string|in:Low,Medium,High',
            'per_page' => 'nullable|integer|min:1|max:100',
        ];
    }
}

// app/Http/Requests/TradersRequest.php
class TradersRequest extends FormRequest
{
    public function rules()
    {
        return [
            'sort' => 'nullable|string|in:roi_30d,pnl,win_rate,aum,copiers_count',
            'direction' => 'nullable|string|in:asc,desc',
            'risk_level' => 'nullable|string|in:Low,Medium,High',
            'per_page' => 'nullable|integer|min:1|max:50',
        ];
    }
}
```
## Rate Limiting

### API Rate Limiting Configuration

```php
// app/Providers/RouteServiceProvider.php
public function boot()
{
    parent::boot();
    
    RateLimiter::for('api', function ($request) {
        return Limit::perMinute(100)->by($request->user()?->id ?: $request->ip());
    });
    
    Route::middleware('auth:sanctum')->group(function () {
        Route::middleware('throttle:api')->group(function () {
            // Protected routes
        });
    });
}
```

## Error Handling

### Custom Exception Classes

```php
// app/Exceptions/InsufficientFundsException.php
class InsufficientFundsException extends Exception
{
    public function render($request)
    {
        return response()->json([
            'error' => [
                'message' => 'Insufficient portfolio value',
                'code' => 422,
            ],
        ], 422);
    }
}

// app/Exceptions/InvalidAllocationException.php
class InvalidAllocationException extends Exception
{
    public function render($request)
    {
        return response()->json([
            'error' => [
                'message' => 'Allocation must be at least $10',
                'code' => 422,
            ],
        ], 422);
    }
}

// app/Exceptions/AlreadyCopyingException.php
class AlreadyCopyingException extends Exception
{
    public function render($request)
    {
        return response()->json([
            'error' => [
                'message' => 'Already copying this trader',
                'code' => 422,
            ],
        ], 422);
    }
}
```

## Security Measures

1. **Authentication**: Laravel Sanctum with Bearer tokens
2. **Input Validation**: Form Request validation classes
3. **SQL Injection Prevention**: Eloquent ORM with parameterized queries
4. **Rate Limiting**: 100 requests per minute per user
5. **CORS**: Restricted to frontend domain
6. **XSS Prevention**: Blade template escaping and input sanitization
7. **HTTPS**: Enforced in production via middleware
8. **CSRF Protection**: Enabled for stateful requests

## Performance Optimization

1. **Database Indexing**: All foreign keys and frequently queried columns indexed
2. **Eager Loading**: Avoid N+1 queries with `with()` relationships
3. **Caching**: Redis caching for market data, trader lists, and portfolios
4. **Queue Jobs**: Background processing for heavy operations
5. **Response Compression**: Gzip enabled for large responses

## Testing Strategy

1. **Unit Tests**: Services and validation rules
2. **Feature Tests**: API endpoints
3. **Integration Tests**: Database operations and relationships

```php
// tests/Feature/Api/TraderControllerTest.php
class TraderControllerTest extends TestCase
{
    public function test_index_returns_paginated_traders()
    {
        $response = $this->get('/api/v1/traders');
        
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data', 'meta'
        ]);
    }
    
    public function test_search_traders_by_name()
    {
        $response = $this->get('/api/v1/traders/search?query=Crypto');
        
        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data'); // Should find CryptoKing
    }
}
```
## Correctness Properties

*A property is a characteristic or behavior that should hold true across all valid executions of a system-essentially, a formal statement about what the system should do. Properties serve as the bridge between human-readable specifications and machine-verifiable correctness guarantees.*

### Property 1: Portfolio Value Conservation

*For any* portfolio operation (copying, stopping, or allocation update), the sum of the user's portfolio value and the total allocation across all copied traders remains constant before and after the operation, minus any fees or profit adjustments.

**Validates: Requirements 4.4, 5.5, 5.6**

### Property 2: Allocation Validation

*For any* copy trader request, if the allocation amount is below $10 or above the user's available portfolio value, the system SHALL reject the operation with a 422 validation error and the portfolio state SHALL remain unchanged.

**Validates: Requirements 4.2, 4.3, 11.1, 11.2**

### Property 3: Stop Loss Range Validation

*For any* copy trader request, if the stop loss percentage is below 1% or above 50%, the system SHALL reject the operation with a 422 validation error and no copy relationship SHALL be created.

**Validates: Requirements 4.3, 11.3**

### Property 4: Profit Share Calculation

*For any* copied trader, the profit share fee (10%) SHALL be calculated as 10% of the positive unrealized PnL (current value minus allocation), and this fee SHALL be consistently applied across all portfolio recalculations.

**Validates: Requirements 4.6, 5.4**

### Property 5: Risk Level Classification Consistency

*For any* trader record, the risk level (Low/Medium/High) SHALL be consistently calculated from the max_drawdown value using the thresholds: <10% = Low, 10-25% = Medium, >25% = High, and this classification SHALL match the value stored in the database.

**Validates: Requirements 6.1, 6.2, 6.3, 6.4, 6.5**

### Property 6: Market Data Freshness

*For any* market pair endpoint, the 24-hour change percentage SHALL be calculated from a price point approximately 24 hours in the past, ensuring that price updates reflect meaningful 24-hour movement rather than instantaneous changes.

**Validates: Requirements 1.4, 8.7**

### Property 7: Pagination Completeness

*For any* paginated trader or market pair list, when the total number of items is N and the page size is M, the system SHALL return exactly ceil(N/M) total pages, with the last page containing N mod M items (or M items if N mod M = 0).

**Validates: Requirements 3.1, 8.1**

### Property 8: Atomic Portfolio Operations

*For any* portfolio operation that modifies multiple database records (e.g., creating a copy and updating portfolio value), either ALL changes SHALL be persisted successfully or NONE SHALL be persisted, maintaining database consistency.

**Validates: Requirements 15.1, 15.2, 15.6**

### Property 9: Authentication Token Invalidity

*For any* authenticated endpoint, once a token is invalidated (logout or expiration), subsequent requests using that token SHALL be rejected with a 401 Unauthorized status.

**Validates: Requirements 2.4, 2.7**

### Property 10: Search Query Independence

*For any* search query that returns results, increasing the page number while keeping the page size constant SHALL return non-overlapping subsets of the total results, ensuring complete coverage across all pages.

**Validates: Requirements 3.6, 8.5**
