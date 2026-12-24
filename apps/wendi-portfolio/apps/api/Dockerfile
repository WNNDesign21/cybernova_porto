# Stage 1: Build static binary
FROM golang:1.24-alpine AS builder

WORKDIR /app

RUN apk add --no-cache git ca-certificates

COPY go.mod go.sum* ./
RUN go mod download || true

COPY . .
RUN go mod tidy
RUN CGO_ENABLED=0 GOOS=linux GOARCH=amd64 go build -ldflags="-w -s" -o monolith-api ./cmd/server/main.go

# Stage 2: Minimal zero-vulnerability runtime
FROM alpine:3.21

WORKDIR /app
RUN apk add --no-cache ca-certificates tzdata

COPY --from=builder /app/monolith-api /app/monolith-api

EXPOSE 8080

CMD ["/app/monolith-api"]
