'use client';

import React, { Component, ErrorInfo, ReactNode } from 'react';

interface Props {
  children: ReactNode;
  fallbackTitle?: string;
}

interface State {
  hasError: boolean;
  errorMessage: string;
}

export class WebGLErrorBoundary extends Component<Props, State> {
  public state: State = {
    hasError: false,
    errorMessage: '',
  };

  private retryTimer: NodeJS.Timeout | null = null;
  private retryAttempts = 0;

  public static getDerivedStateFromError(error: Error): State {
    return { hasError: true, errorMessage: error?.message || 'WebGL Context Creation Error' };
  }

  public componentDidCatch(error: Error, errorInfo: ErrorInfo) {
    console.warn('[WebGLErrorBoundary] WebGL context dropped by browser. Auto-recovering...', error?.message);
    
    // Auto retry immediately after browser frees context
    if (this.retryAttempts < 5) {
      this.retryAttempts++;
      const delay = Math.min(1000 * this.retryAttempts, 2500);
      this.retryTimer = setTimeout(() => {
        this.setState({ hasError: false, errorMessage: '' });
      }, delay);
    }
  }

  public componentWillUnmount() {
    if (this.retryTimer) {
      clearTimeout(this.retryTimer);
    }
  }

  private handleRetry = () => {
    this.retryAttempts = 0;
    this.setState({ hasError: false, errorMessage: '' });
  };

  public render() {
    // While auto-recovering in the background, keep transparent background so no ugly warnings cover the UI
    if (this.state.hasError) {
      return (
        <div className="fixed inset-0 flex items-center justify-center bg-[#010204] pointer-events-none select-none z-0">
          <div className="w-1.5 h-1.5 rounded-full bg-sky-500 animate-ping opacity-60" />
        </div>
      );
    }

    return this.props.children;
  }
}
